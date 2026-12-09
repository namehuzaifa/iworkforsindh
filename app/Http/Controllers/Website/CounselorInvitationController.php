<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\CounselorInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The page a counselor opens from the admin's invitation email. They fill
 * in the rest of the account; the account is active right away (the admin
 * invited them), they are logged in and can add counseling sessions.
 */
class CounselorInvitationController extends Controller
{
    public function show(string $token)
    {
        $invitation = CounselorInvitation::findByToken($token);

        if ($problem = $this->problem($invitation)) {
            return $this->invalid($problem);
        }

        return view('frontend.pages.counselor.invitation', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token)
    {
        $invitation = CounselorInvitation::findByToken($token);

        if ($problem = $this->problem($invitation)) {
            return $this->invalid($problem);
        }

        // CNIC is stored as digits only (like the register form)
        $request->merge(['nic' => preg_replace('/\D/', '', (string) $request->input('nic'))]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:users,phone',
            'nic' => 'required|digits:13|unique:users,nic',
            'password' => 'required|string|min:8|max:100|confirmed',
            'specialization' => 'required|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'bio' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|max:2048',
        ], [
            'nic.digits' => 'Enter the 13 digits of your CNIC.',
            'nic.unique' => 'This CNIC is already used by another account.',
            'phone.unique' => 'This phone number is already used by another account.',
        ]);

        $photo = $request->hasFile('photo')
            ? str_replace(chr(92), '/', (string) uploadFileToPublic($request->file('photo'), 'images/counselors'))
            : null;

        try {
            $user = DB::transaction(function () use ($invitation, $data, $photo) {
                // the same link submitted twice at once: only the first one counts
                $locked = CounselorInvitation::whereKey($invitation->id)->lockForUpdate()->first();
                if (! $locked || $locked->accepted_at || User::where('email', $locked->email)->exists()) {
                    return null;
                }

                $user = User::create([
                    'role' => 'counselor',
                    'name' => $data['name'],
                    'username' => Str::slug($data['name']).'_'.Str::random(5),
                    'email' => $locked->email,
                    'phone' => $data['phone'],
                    'nic' => $data['nic'],
                    'password' => bcrypt($data['password']),
                    'email_verified_at' => now(),
                    'image' => $photo ?? 'backend/image/default.png',
                ]);

                // a new counselor starts inactive (User::booted); invited by the admin = approved
                $user->forceFill(['status' => 1])->save();

                $user->counselor()->firstOrCreate([])->update([
                    'specialization' => $data['specialization'],
                    'experience_years' => $data['experience_years'] ?? null,
                    'bio' => $data['bio'] ?? null,
                    'photo' => $photo,
                ]);

                $locked->forceFill(['accepted_at' => now(), 'user_id' => $user->id])->save();

                return $user;
            });
        } catch (\Throwable $e) {
            $this->deletePhoto($photo);
            throw $e;
        }

        if (! $user) {
            $this->deletePhoto($photo);

            return $this->invalid($this->problem($invitation->fresh()) ?? 'used');
        }

        // whoever was logged in on this browser is replaced by the new counselor
        Auth::guard('user')->logout();
        Auth::guard('user')->login($user);
        $request->session()->regenerate();

        flashSuccess(__('Welcome :name! Your counselor account is ready. Add your first counseling session.', ['name' => $user->name]));

        return redirect()->route('counselor.counseling.create');
    }

    /** Why the link cannot be used, or null when it can. */
    private function problem(?CounselorInvitation $invitation): ?string
    {
        if (! $invitation) {
            return 'invalid';
        }
        if ($invitation->accepted_at) {
            return 'used';
        }
        if (User::where('email', $invitation->email)->exists()) {
            return 'account_exists';
        }
        if ($invitation->isExpired()) {
            return 'expired';
        }

        return null;
    }

    private function invalid(string $problem)
    {
        return response()->view('frontend.pages.counselor.invitation-invalid', compact('problem'), 410);
    }

    private function deletePhoto(?string $photo): void
    {
        if ($photo && str_starts_with($photo, 'uploads/images/counselors/')) {
            File::delete(public_path($photo));
        }
    }
}
