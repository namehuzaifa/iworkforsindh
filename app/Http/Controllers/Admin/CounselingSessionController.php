<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CounselingCategory;
use App\Models\CounselingSession;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Admin: see every counselor's sessions, turn them on/off, delete them.
 */
class CounselingSessionController extends Controller
{
    public function index(Request $request)
    {
        $query = CounselingSession::with(['counselor.user', 'counselingCategory', 'schedules'])
            ->withCount([
                'bookings',
                'bookings as open_bookings_count' => function ($q) {
                    $q->whereIn('status', ['pending', 'confirmed']);
                },
            ]);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhereHas('counselor.user', function ($q2) use ($keyword) {
                        $q2->where('name', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status == 1);
        }

        if ($request->filled('category_id')) {
            $query->where('counseling_category_id', $request->category_id);
        }

        // from the Counselors page: "sessions of this counselor"
        $counselorUser = null;
        if ($request->filled('counselor')) {
            $counselorUser = User::where('role', 'counselor')->find($request->counselor);
            $query->whereHas('counselor', function ($q) use ($request) {
                $q->where('user_id', $request->counselor);
            });
        }

        $request->sort_by == 'oldest' ? $query->oldest() : $query->latest();

        $sessions = $query->paginate(15)->withQueryString();
        $categories = CounselingCategory::all();

        return view('backend.counseling-sessions.index', compact('sessions', 'categories', 'counselorUser'));
    }

    public function show(CounselingSession $session)
    {
        $session->load([
            'counselor.user',
            'counselingCategory',
            'schedules',
            'bookings' => function ($q) {
                $q->with('candidate.user')->latest('booking_date');
            },
        ]);

        return view('backend.counseling-sessions.show', compact('session'));
    }

    /**
     * Turn a session on (1) or off (0). Off hides it from the website and app.
     */
    public function statusChange(Request $request, CounselingSession $session)
    {
        $request->validate(['status' => 'required|in:0,1']);

        $session->update(['is_active' => $request->status == 1]);

        return responseSuccess($session->is_active ? 'Session is now active.' : 'Session is now inactive and hidden from the website and app.');
    }

    /**
     * Delete a session. Its schedule, bookings and reviews go with it.
     */
    public function destroy(CounselingSession $session)
    {
        $title = $session->title;
        $session->delete();

        flashSuccess('Session "'.$title.'" deleted.');

        return redirect()->route('admin.counseling-sessions.index');
    }
}
