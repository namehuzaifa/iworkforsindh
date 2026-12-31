<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CounselingReview;
use App\Models\User;
use Illuminate\Http\Request;

/** What candidates say about their counseling sessions, for every counselor. */
class CounselingReviewController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! userCan('candidate.view'), 403);

        $query = CounselingReview::query();
        if (in_array($request->rating, ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $request->rating);
        }
        if ($request->filled('counselor')) {
            $query->whereHas('session.counselor', fn ($q) => $q->where('user_id', $request->counselor));
        }

        return view('backend.counseling-reviews.index', [
            'average' => (clone $query)->avg('rating'),
            'total' => (clone $query)->count(),
            'reviews' => $query->with('candidate.user', 'session.counselor.user', 'booking')->latest('id')->paginate(20)->withQueryString(),
            'counselors' => User::where('role', 'counselor')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function destroy(CounselingReview $review)
    {
        abort_if(! userCan('candidate.delete'), 403);

        $review->delete();
        flashSuccess(__('The review was deleted.'));

        return back();
    }
}
