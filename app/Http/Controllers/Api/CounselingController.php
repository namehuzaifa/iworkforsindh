<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Counseling\CounselingBookingResource;
use App\Http\Resources\Counseling\CounselingSessionResource;
use App\Models\CounselingBooking;
use App\Models\CounselingCategory;
use App\Models\CounselingSession;
use App\Services\Counseling\BookingMailer;
use App\Services\Counseling\SessionAttendance;
use Carbon\Carbon;
use F9Web\ApiResponseHelpers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CounselingController extends Controller
{
    use ApiResponseHelpers;

    /** Counsellors enter their times in Pakistan time. */
    private const TIMEZONE = 'Asia/Karachi';

    // ─────────────────────────────────────────────────────────────────
    // PUBLIC ENDPOINTS (no auth required)
    // ─────────────────────────────────────────────────────────────────

    /**
     * GET /api/counseling/categories
     * All counseling categories list
     */
    public function categories(): JsonResponse
    {
        // count only sessions candidates can actually see
        $categories = CounselingCategory::withCount(['sessions' => function ($q) {
            $q->visible();
        }])->get()->map(function ($cat) {
            return [
                'id'             => $cat->id,
                'name'           => $cat->name,
                'slug'           => $cat->slug,
                'sessions_count' => $cat->sessions_count,
            ];
        });

        return $this->respondWithSuccess([
            'data' => $categories,
        ]);
    }

    /**
     * GET /api/counseling/sessions
     * Active sessions list — supports ?search= and ?category_id=
     */
    public function sessions(Request $request): JsonResponse
    {
        $query = CounselingSession::visible()
            ->with(['counselor.user', 'schedules', 'counselingCategory', 'reviews'])
            ->withCount('bookings');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('counselor.user', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('counseling_category_id', $request->category_id);
        }

        $perPage = min((int) $request->get('per_page', 12), 50);
        $sessions = $query->latest()->paginate($perPage);

        return $this->respondWithSuccess([
            'data' => CounselingSessionResource::collection($sessions),
            'meta' => [
                'current_page' => $sessions->currentPage(),
                'last_page'    => $sessions->lastPage(),
                'per_page'     => $sessions->perPage(),
                'total'        => $sessions->total(),
            ],
        ]);
    }

    /**
     * GET /api/counseling/sessions/{id}
     * Single session detail with schedules, counselor, category, reviews
     */
    public function sessionDetail(CounselingSession $session): JsonResponse
    {
        if (! $session->isVisible()) {
            return $this->respondNotFound('Session not found or inactive.');
        }

        $session->load(['counselor.user', 'schedules', 'counselingCategory', 'reviews']);

        return $this->respondWithSuccess([
            'data' => new CounselingSessionResource($session),
        ]);
    }

    /**
     * GET /api/counseling/sessions/{id}/slots?date=YYYY-MM-DD
     * Available 30-minute time slots for a given date
     */
    public function sessionSlots(Request $request, CounselingSession $session): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $date = Carbon::parse($request->date)->toDateString();

        return $this->respondWithSuccess([
            'data' => [
                'session_id' => $session->id,
                'date'       => $date,
                // an inactive session has no times (same shape, so the app can parse it)
                'slots'      => $session->isVisible() ? $this->slotsFor($session, $date) : [],
            ],
        ]);
    }

    /**
     * The session's 30-minute times on a date, each with is_booked (someone
     * already booked it; as on the website it can still be booked) and
     * is_past (today's times that have started, Pakistan time).
     */
    private function slotsFor(CounselingSession $session, string $date): array
    {
        $now = now(self::TIMEZONE);

        return array_map(function ($slot) use ($date, $now) {
            $slot['is_past'] = Carbon::parse($date.' '.$slot['start_time'], self::TIMEZONE)->lte($now);

            return $slot;
        }, $session->getSlotsForDate($date));
    }

    /**
     * Null when start/end is one of the session's times on that date and has
     * not started; otherwise the error to return.
     */
    private function slotError(CounselingSession $session, string $date, string $start, string $end): ?JsonResponse
    {
        foreach ($this->slotsFor($session, $date) as $slot) {
            if ($slot['start_time'] === $start && $slot['end_time'] === $end && ! $slot['is_past']) {
                return null;
            }
        }

        return response()->json([
            'status'  => false,
            'message' => 'This time is not available. Please choose one of the session\'s free times.',
        ], 422);
    }

    // ─────────────────────────────────────────────────────────────────
    // CANDIDATE AUTHENTICATED ENDPOINTS
    // ─────────────────────────────────────────────────────────────────

    /**
     * POST /api/candidate/counseling/book
     * Book a counseling session slot
     *
     * Body: session_id, date, start_time, end_time, notes?
     */
    public function book(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|exists:counseling_sessions,id',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i',
            'notes'      => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $session = CounselingSession::findOrFail($request->session_id);

        if (! $session->isVisible()) {
            return response()->json([
                'status'  => false,
                'message' => 'This session is no longer available.',
            ], 422);
        }

        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate) {
            return response()->json([
                'status'  => false,
                'message' => 'Candidate profile not found.',
            ], 403);
        }

        $date = Carbon::parse($request->date)->toDateString();

        if ($error = $this->slotError($session, $date, $request->start_time, $request->end_time)) {
            return $error;
        }

        // Check duplicate booking: same session, same candidate, same date
        $duplicateBooking = CounselingBooking::where('counseling_session_id', $request->session_id)
            ->where('candidate_id', $candidate->id)
            ->where('booking_date', $date)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($duplicateBooking) {
            return response()->json([
                'status'  => false,
                'message' => 'You already have a booking for this session on this date.',
            ], 422);
        }

        // As on the website, a time another candidate booked can still be
        // booked (one Zoom meeting per session); is_booked only informs.

        try {
            $booking = CounselingBooking::create([
                'counseling_session_id' => $request->session_id,
                'candidate_id'          => $candidate->id,
                'booking_date'          => $date,
                'start_time'            => $request->start_time,
                'end_time'              => $request->end_time,
                'status'                => 'confirmed',
                'notes'                 => $request->notes,
            ]);

            // the details by email to the candidate and the counselor
            BookingMailer::booked($booking);

            $booking->load(['counselingSession.counselor.user', 'review']);

            return $this->respondWithSuccess([
                'message' => 'Session booked successfully! Check Zoom details in your booking.',
                'data'    => new CounselingBookingResource($booking),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/candidate/counseling/bookings
     * Candidate ki apni bookings (upcoming + past)
     */
    public function myBookings(): JsonResponse
    {
        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate) {
            return response()->json([
                'status'  => false,
                'message' => 'Candidate profile not found.',
            ], 403);
        }

        $upcomingBookings = CounselingBooking::where('candidate_id', $candidate->id)
            ->upcoming()
            ->with(['counselingSession.counselor.user', 'review'])
            ->get();

        $pastBookings = CounselingBooking::where('candidate_id', $candidate->id)
            ->past()
            ->with(['counselingSession.counselor.user', 'review'])
            ->get();

        return $this->respondWithSuccess([
            'data' => [
                'upcoming' => CounselingBookingResource::collection($upcomingBookings),
                'past'     => CounselingBookingResource::collection($pastBookings),
            ],
        ]);
    }

    /**
     * POST /api/candidate/counseling/bookings/{booking}/reschedule
     * Booking reschedule karna
     *
     * Body: date, start_time, end_time, notes?
     */
    public function reschedule(Request $request, CounselingBooking $booking): JsonResponse
    {
        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate || $booking->candidate_id !== $candidate->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (! $booking->canBeChanged()) {
            return response()->json([
                'status'  => false,
                'message' => 'This booking cannot be rescheduled.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i',
            'notes'      => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $session = $booking->counselingSession;

        if (! $session->isVisible()) {
            return response()->json([
                'status'  => false,
                'message' => 'This session is no longer available.',
            ], 422);
        }

        $date = Carbon::parse($request->date)->toDateString();

        if ($error = $this->slotError($session, $date, $request->start_time, $request->end_time)) {
            return $error;
        }

        // Check if new slot is taken by someone else (exclude current booking);
        // the website's reschedule checks this too
        $slotTaken = CounselingBooking::where('counseling_session_id', $session->id)
            ->where('id', '!=', $booking->id)
            ->where('booking_date', $date)
            ->where('start_time', $request->start_time)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($slotTaken) {
            return response()->json([
                'status'  => false,
                'message' => 'This slot is already booked. Please choose another time.',
            ], 422);
        }

        try {
            $booking->update([
                'booking_date' => $date,
                'start_time'   => $request->start_time,
                'end_time'     => $request->end_time,
                'notes'        => $request->notes ?? $booking->notes,
                // a new day gets its own "session is today" email
                'reminder_sent_at' => null,
            ]);

            $booking->load(['counselingSession.counselor.user', 'review']);

            return $this->respondWithSuccess([
                'message' => 'Booking rescheduled successfully!',
                'data'    => new CounselingBookingResource($booking),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/candidate/counseling/bookings/{booking}/cancel
     * Booking cancel karna
     */
    public function cancelBooking(CounselingBooking $booking): JsonResponse
    {
        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate || $booking->candidate_id !== $candidate->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (! $booking->canBeChanged()) {
            return response()->json([
                'status'  => false,
                'message' => 'This booking cannot be cancelled.',
            ], 422);
        }

        try {
            $booking->update(['status' => 'cancelled']);

            return $this->respondWithSuccess([
                'message' => 'Booking cancelled successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/candidate/counseling/bookings/{booking}/counselor-absent
     * Counselor session mein nahi aaya (dono ko email jati hai)
     */
    public function counselorAbsent(CounselingBooking $booking): JsonResponse
    {
        return $this->attendance(
            $booking,
            fn () => SessionAttendance::reportAbsent($booking, CounselingBooking::COUNSELOR),
            'Thank you. The booking is marked as Counselor absent. You can now review the counselor.',
            'This booking cannot be marked as Counselor absent.'
        );
    }

    /**
     * POST /api/candidate/counseling/bookings/{booking}/was-there
     * Counselor ne candidate ko absent kaha; candidate kehta hai "main tha"
     */
    public function wasThere(CounselingBooking $booking): JsonResponse
    {
        return $this->attendance(
            $booking,
            fn () => SessionAttendance::dispute($booking, CounselingBooking::CANDIDATE),
            'Thank you. The admin will see your answer.',
            'This booking cannot be changed.'
        );
    }

    /** Runs $save on the candidate's own booking and answers with the booking as it is now. */
    private function attendance(CounselingBooking $booking, callable $save, string $done, string $refused): JsonResponse
    {
        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate || $booking->candidate_id !== $candidate->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (! $save()) {
            return response()->json([
                'status'  => false,
                'message' => $refused,
            ], 422);
        }

        return $this->respondWithSuccess([
            'message' => $done,
            'data'    => new CounselingBookingResource($booking->load(['counselingSession.counselor.user', 'review'])),
        ]);
    }

    /**
     * POST /api/candidate/counseling/bookings/{booking}/review
     * Review: completed session, ya jis mein counselor nahi aaya
     *
     * Body: rating (1-5), comment?
     */
    public function storeReview(Request $request, CounselingBooking $booking): JsonResponse
    {
        $candidate = auth('sanctum')->user()->candidate;

        if (! $candidate || $booking->candidate_id !== $candidate->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        if ($booking->review) {
            return response()->json([
                'status'  => false,
                'message' => 'You have already submitted a review for this session.',
            ], 422);
        }

        if (! $booking->canBeReviewed()) {
            return response()->json([
                'status'  => false,
                'message' => 'You can only review completed sessions, or ones the counselor did not come to.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $review = \App\Models\CounselingReview::create([
                'counseling_session_id' => $booking->counseling_session_id,
                'counseling_booking_id' => $booking->id,
                'candidate_id'          => $candidate->id,
                'rating'                => $request->rating,
                'comment'               => $request->comment,
            ]);

            return $this->respondWithSuccess([
                'message' => 'Thank you for your review!',
                'data'    => [
                    'id'      => $review->id,
                    'rating'  => $review->rating,
                    'comment' => $review->comment,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }
}
