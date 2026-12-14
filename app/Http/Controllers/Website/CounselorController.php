<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Counselor;
use App\Services\Counseling\CounselorPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CounselorController extends Controller
{
    /**
     * Counselor Dashboard
     */
    public function dashboard()
    {
        try {
            $user = auth()->user();
            $counselor = $user->counselor;

            // Statistics for dashboard
            $data['totalSessions'] = $counselor ? $counselor->counselingSessions()->count() : 0;
            $data['activeSessions'] = $counselor ? $counselor->counselingSessions()->where('is_active', true)->count() : 0;

            // Get total bookings for counselor's sessions
            $data['totalBookings'] = 0;
            if ($counselor) {
                $data['totalBookings'] = \App\Models\CounselingBooking::whereHas('counselingSession', function($q) use ($counselor) {
                    $q->where('counselor_id', $counselor->id);
                })->count();
            }

            $data['photoUrl'] = $counselor ? $counselor->image_url : asset('backend/image/default.png');
            $data['hasPhoto'] = (bool) $counselor?->getRawOriginal('photo');

            return view('frontend.pages.counselor.dashboard', $data);
        } catch (\Exception $e) {
            flashError('An error occurred: '.$e->getMessage());
            return back();
        }
    }

    /**
     * The counselor's photo, shown to candidates on the sessions and bookings:
     * a new picture, or (adjust=1) the current one cropped again. The square
     * picked in the crop box (crop_x / crop_y / crop_size) is saved as a
     * sharp 400 x 400 photo (CounselorPhoto).
     */
    public function updatePhoto(Request $request)
    {
        $adjust = $request->boolean('adjust') && ! $request->hasFile('photo');

        $request->validate([
            'photo' => [$adjust ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'crop_x' => ['nullable', 'integer', 'min:0'],
            'crop_y' => ['nullable', 'integer', 'min:0'],
            'crop_size' => ['nullable', 'integer', 'min:1'],
        ], [
            'photo.required' => __('Choose a photo first.'),
            'photo.image' => __('The photo must be a picture (JPG or PNG).'),
            'photo.mimes' => __('The photo must be a JPG, PNG or WEBP picture.'),
            'photo.max' => __('The photo can be at most 2 MB.'),
        ]);

        $user = $request->user();
        $counselor = $user->counselor ?: $user->counselor()->create([]);
        $old = $counselor->getRawOriginal('photo');
        $oldIsOurs = $old && Str::startsWith($old, Counselor::PHOTO_DIR.'/') && ! str_contains($old, '..') && is_file(public_path($old));

        if ($adjust && ! $oldIsOurs) {
            return back()->withErrors(['photo' => __('Upload a photo first.')]);
        }

        $crop = ['x' => $request->input('crop_x'), 'y' => $request->input('crop_y'), 'size' => $request->input('crop_size')];

        try {
            $source = $adjust ? public_path($old) : $request->file('photo')->getRealPath();
            $path = CounselorPhoto::store($source, $crop);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['photo' => __('This picture could not be read. Please try another JPG or PNG.')]);
        }

        $counselor->update(['photo' => $path]);

        // only an earlier upload of this counselor's is removed, never a shared default
        if ($oldIsOurs && $old !== $path) {
            @unlink(public_path($old));
        }

        flashSuccess(__('Your photo has been updated.'));

        return redirect()->route('counselor.dashboard');
    }
}
