<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\CounselorApprovedNotification;
use Illuminate\Http\Request;

class CounselorController extends Controller
{
    /**
     * Display a listing of all registered counselors.
     */
    public function index(Request $request)
    {
        try {
            $query = User::where('role', 'counselor')
                ->with('counselor', 'contactInfo')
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

            return view('backend.counselors.index', compact('counselors', 'pendingCount'));
        } catch (\Exception $e) {
            flashError('An error occurred: ' . $e->getMessage());
            return back();
        }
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
