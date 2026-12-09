<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CounselingBooking;
use App\Models\CounselingSession;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Admin: every counseling booking, with filters
 * (upcoming / expired / completed / cancelled, counselor, session, dates).
 */
class CounselingBookingController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $query = $this->filtered($request);

        if (array_key_exists($request->status, CounselingBooking::DISPLAY_STATUSES)) {
            $query->displayStatus($request->status);
        }

        $bookings = $query->with(['candidate.user', 'counselingSession.counselor.user'])
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(20)
            ->withQueryString();

        // count per status, with the other filters applied
        $counts = [];
        foreach (array_keys(CounselingBooking::DISPLAY_STATUSES) as $status) {
            $counts[$status] = $this->filtered($request)->displayStatus($status)->count();
        }

        $counselors = User::where('role', 'counselor')
            ->whereHas('counselor.counselingSessions.bookings')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $session = $request->filled('session')
            ? CounselingSession::find($request->session)
            : null;

        return view('backend.counseling-bookings.index', compact('bookings', 'counts', 'counselors', 'session'));
    }

    /**
     * Bookings query with every filter except status.
     */
    private function filtered(Request $request)
    {
        $query = CounselingBooking::query();

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('candidate.user', function ($q2) use ($keyword) {
                    $q2->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                })->orWhereHas('counselingSession', function ($q2) use ($keyword) {
                    $q2->where('title', 'like', "%{$keyword}%");
                });
            });
        }

        if ($request->filled('counselor')) {
            $query->whereHas('counselingSession.counselor', function ($q) use ($request) {
                $q->where('user_id', $request->counselor);
            });
        }

        if ($request->filled('session')) {
            $query->where('counseling_session_id', $request->session);
        }

        if ($request->filled('from')) {
            $query->whereDate('booking_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('booking_date', '<=', $request->to);
        }

        return $query;
    }
}
