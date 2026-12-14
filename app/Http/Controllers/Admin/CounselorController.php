<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CounselingBooking;
use App\Models\CounselorInvitation;
use App\Models\User;
use App\Notifications\CounselorApprovedNotification;
use App\Notifications\CounselorInvitationNotification;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class CounselorController extends Controller
{
    /**
     * Display a listing of all registered counselors.
     */
    public function index(Request $request)
    {
        try {
            $query = User::where('role', 'counselor')
                ->with('counselor.user', 'contactInfo')
                ->withCount('counselingSessions');

            // Search by name or email
            if ($request->keyword && $request->keyword != null) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'LIKE', "%{$request->keyword}%")
                      ->orWhere('email', 'LIKE', "%{$request->keyword}%");
                });
            }

            // Filter by status
            if ($request->has('status') && $request->status !== null && $request->status !== '') {
                $query->where('status', $request->status);
            }

            // Sort
            if ($request->sort_by == 'oldest') {
                $query->oldest();
            } else {
                $query->latest();
            }

            $counselors = $query->paginate(10)->withQueryString();

            $pendingCount = User::where('role', 'counselor')->where('status', 0)->count();

            // invitations not used yet (expired ones too, so they can be resent)
            $invitations = CounselorInvitation::pending()->latest()->get();

            // bookings per counselor on this page, for the delete warning
            $bookingCounts = $this->bookingCounts($counselors->pluck('id')->all());

            return view('backend.counselors.index', compact('counselors', 'pendingCount', 'invitations', 'bookingCounts'));
        } catch (\Exception $e) {
            flashError('An error occurred: ' . $e->getMessage());
            return back();
        }
    }

    public function create()
    {
        return view('backend.counselors.create');
    }

    /**
     * Admin invites a counselor by name and email. The counselor gets an
     * email with a link to set up the rest of the account; the account is
     * active as soon as they finish. Inviting the same email again sends a
     * new link (the old one stops working).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
        ], [
            'email.unique' => 'This email already has an account on the website.',
        ]);

        $invitation = CounselorInvitation::pending()->where('email', $data['email'])->first()
            ?? new CounselorInvitation(['email' => $data['email']]);
        $invitation->fill(['name' => $data['name'], 'invited_by' => auth('admin')->id()]);

        $this->sendInvitation($invitation);

        return redirect()->route('admin.counselors.index');
    }

    /** A new link for a pending invitation (also for an expired one). */
    public function resendInvitation(CounselorInvitation $invitation)
    {
        if ($invitation->accepted_at) {
            flashError(__('This invitation has already been used.'));

            return redirect()->route('admin.counselors.index');
        }

        $this->sendInvitation($invitation);

        return redirect()->route('admin.counselors.index');
    }

    /** Withdraw a pending invitation: its link stops working. */
    public function cancelInvitation(CounselorInvitation $invitation)
    {
        if (! $invitation->accepted_at) {
            $invitation->delete();
            flashSuccess(__('Invitation cancelled. Its link no longer works.'));
        }

        return redirect()->route('admin.counselors.index');
    }

    /**
     * Save the invitation with a new link and email it. When the email
     * cannot be sent, the link is shown once on the list page so the admin
     * can send it another way (a toast would disappear too soon).
     */
    private function sendInvitation(CounselorInvitation $invitation): void
    {
        $token = $invitation->renewToken();

        try {
            Notification::route('mail', $invitation->email)
                ->notify(new CounselorInvitationNotification($invitation, $token));
            flashSuccess(__('Invitation sent to :email.', ['email' => $invitation->email]));
        } catch (\Throwable $e) {
            report($e);
            flashWarning(__('The invitation email could not be sent.'));
            session()->flash('counselor_invite_link', [
                'email' => $invitation->email,
                'link' => $invitation->link($token),
            ]);
        }
    }

    /**
     * Delete a counselor for good: the account, the profile and photo, and
     * all their counseling sessions with the bookings and reviews on them
     * (the same deletion as when a user deletes their own account).
     */
    public function destroy(User $user)
    {
        abort_unless($user->role === 'counselor', 404);

        $name = $user->name;

        try {
            (new AccountDeletionService)->delete($user);
        } catch (\Throwable $e) {
            report($e);
            flashError(__('The counselor could not be deleted: :error', ['error' => $e->getMessage()]));

            return redirect()->route('admin.counselors.index');
        }

        flashSuccess(__(':name has been deleted, with all their counseling sessions and bookings.', ['name' => $name]));

        return redirect()->route('admin.counselors.index');
    }

    /**
     * Bookings on each counselor's sessions, keyed by user id:
     * ['total' => all bookings, 'upcoming' => pending/confirmed, not over yet].
     */
    private function bookingCounts(array $userIds): array
    {
        if (! $userIds) {
            return [];
        }

        $base = fn () => CounselingBooking::query()
            ->join('counseling_sessions', 'counseling_sessions.id', '=', 'counseling_bookings.counseling_session_id')
            ->join('counselors', 'counselors.id', '=', 'counseling_sessions.counselor_id')
            ->whereIn('counselors.user_id', $userIds)
            ->groupBy('counselors.user_id')
            ->selectRaw('counselors.user_id, count(*) as aggregate');

        $total = $base()->toBase()->pluck('aggregate', 'user_id');
        $upcoming = $base()->yetToHappen()->toBase()->pluck('aggregate', 'user_id');

        $counts = [];
        foreach ($userIds as $id) {
            $counts[$id] = ['total' => (int) ($total[$id] ?? 0), 'upcoming' => (int) ($upcoming[$id] ?? 0)];
        }

        return $counts;
    }

    /**
     * Approve / activate (status 1) or deactivate (status 0) a counselor.
     * An inactive counselor cannot log in and their sessions are hidden
     * from the website and the app. Turning a counselor on emails them
     * that the account is approved.
     */
    public function statusChange(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'status' => 'required|in:0,1',
        ]);

        $user = User::where('role', 'counselor')->find($request->id);

        if (! $user) {
            return response()->json(['message' => 'Counselor not found.'], 404);
        }

        $approving = $request->status == 1 && ! $user->status;

        $user->status = (int) $request->status;
        $user->save();

        if (! $user->status) {
            return responseSuccess(__('Counselor deactivated. Their sessions are hidden and they cannot log in.'));
        }

        if (! $approving) {
            return responseSuccess(__('Counselor activated successfully'));
        }

        try {
            $user->notify(new CounselorApprovedNotification);

            return responseSuccess(__('Counselor approved. An approval email has been sent to :email.', ['email' => $user->email]));
        } catch (\Throwable $e) {
            report($e);

            return responseSuccess(__('Counselor approved, but the approval email could not be sent.'));
        }
    }
}
