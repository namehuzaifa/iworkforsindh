<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Counselor;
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
     * The counselor's photo, shown to candidates on the sessions and bookings.
     */
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'photo.required' => __('Choose a photo first.'),
            'photo.image' => __('The photo must be a picture (JPG or PNG).'),
            'photo.mimes' => __('The photo must be a JPG, PNG or WEBP picture.'),
            'photo.max' => __('The photo can be at most 2 MB.'),
        ]);

        $user = $request->user();
        $counselor = $user->counselor ?: $user->counselor()->create([]);
        $old = $counselor->getRawOriginal('photo');

        $path = str_replace(chr(92), '/', (string) uploadFileToPublic($request->file('photo'), 'images/counselors'));
        $counselor->update(['photo' => $path]);

        // only an earlier upload of this counselor's is removed, never a shared default
        if ($old && $old !== $path && Str::startsWith($old, Counselor::PHOTO_DIR.'/') && ! str_contains($old, '..')
            && is_file(public_path($old))) {
            @unlink(public_path($old));
        }

        flashSuccess(__('Your photo has been updated.'));

        return redirect()->route('counselor.dashboard');
    }
}
