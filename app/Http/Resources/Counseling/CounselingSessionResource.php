<?php

namespace App\Http\Resources\Counseling;

use App\Models\CounselingBooking;
use Illuminate\Http\Resources\Json\JsonResource;

class CounselingSessionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $counselor = $this->counselor;
        $counselorUser = $counselor ? $counselor->user : null;

        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'fee'         => (float) $this->fee,
            'is_active'   => $this->is_active,

            // Zoom info: only for the signed-in candidate with an active
            // booking of this session (the website shows it only in their
            // bookings); null for everyone else, as these routes are public
            'zoom_link'       => $this->viewerHasBooking($request) ? $this->zoom_link : null,
            'zoom_meeting_id' => $this->viewerHasBooking($request) ? $this->zoom_meeting_id : null,
            'zoom_passcode'   => $this->viewerHasBooking($request) ? $this->zoom_passcode : null,

            // Category
            'category' => $this->whenLoaded('counselingCategory', function () {
                return [
                    'id'   => $this->counselingCategory->id,
                    'name' => $this->counselingCategory->name,
                    'slug' => $this->counselingCategory->slug,
                ];
            }),

            // Counselor info
            'counselor' => $counselor ? [
                'id'               => $counselor->id,
                'name'             => $counselorUser ? $counselorUser->name : null,
                'specialization'   => $counselor->specialization,
                'bio'              => $counselor->bio,
                'experience_years' => $counselor->experience_years,
                'photo_url'        => $counselor->image_url,
            ] : null,

            // Available days/schedules
            'schedules' => $this->whenLoaded('schedules', function () {
                return $this->schedules->map(function ($schedule) {
                    return [
                        'day_of_week' => $schedule->day_of_week,
                        'day_name'    => $schedule->day_name,
                        'start_time'  => $schedule->start_time,
                        'end_time'    => $schedule->end_time,
                    ];
                });
            }),

            // Available day numbers array (for calendar highlighting)
            'available_days' => $this->whenLoaded('schedules', function () {
                return $this->schedules->pluck('day_of_week')->values();
            }),

            // Ratings summary
            'reviews_count'  => $this->whenLoaded('reviews', function () {
                return $this->reviews->count();
            }),
            'average_rating' => $this->whenLoaded('reviews', function () {
                return $this->reviews->count()
                    ? round($this->reviews->avg('rating'), 1)
                    : null;
            }),

            'bookings_count' => $this->when(isset($this->bookings_count), $this->bookings_count),

            'created_at' => $this->created_at ? $this->created_at->toDateTimeString() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toDateTimeString() : null,
        ];
    }

    /**
     * Whether the request's signed-in candidate (optional Bearer token) has a
     * pending or confirmed booking of this session. Looked up once per request.
     */
    private function viewerHasBooking($request): bool
    {
        $ids = $request->attributes->get('counseling_booked_session_ids');

        if ($ids === null) {
            $candidate = auth('sanctum')->user()?->candidate;

            $ids = $candidate
                ? CounselingBooking::where('candidate_id', $candidate->id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->pluck('counseling_session_id')
                    ->all()
                : [];

            $request->attributes->set('counseling_booked_session_ids', $ids);
        }

        return in_array($this->id, $ids);
    }
}
