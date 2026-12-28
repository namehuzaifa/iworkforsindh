<?php

namespace App\Http\Resources\Counseling;

use App\Models\CounselingBooking;
use Illuminate\Http\Resources\Json\JsonResource;

class CounselingBookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $session  = $this->counselingSession;
        $counselor = $session ? $session->counselor : null;
        // Zoom details only while the booking is active (not cancelled/completed)
        $active = in_array($this->status, ['pending', 'confirmed']);

        return [
            'id'           => $this->id,
            'booking_date' => $this->booking_date ? $this->booking_date->toDateString() : null,
            'start_time'   => $this->start_time,
            'end_time'     => $this->end_time,
            // "absent" is new and the app does not know it: it stays
            // "cancelled" here, and absent_party says who did not come
            'status'       => $this->status === 'absent' ? 'cancelled' : $this->status,
            'absent_party' => $this->absent_party,
            'absent_disputed' => (bool) $this->absent_disputed_at,
            // which buttons to show the candidate now, by the server's clock
            'can_change'          => $this->canBeChanged(),
            'can_report_absent'   => $this->canReportAbsent(CounselingBooking::COUNSELOR),
            'report_absent_from'  => $this->reportAbsentFrom()->toIso8601String(),
            'can_say_i_was_there' => $this->canDisputeAbsence(CounselingBooking::CANDIDATE),
            'can_review'          => $this->canBeReviewed(),
            'notes'        => $this->notes,

            // Session info
            'session' => $session ? [
                'id'          => $session->id,
                'title'       => $session->title,
                'description' => $session->description,
                'fee'         => (float) $session->fee,
                'zoom_link'       => $active ? $session->zoom_link : null,
                'zoom_meeting_id' => $active ? $session->zoom_meeting_id : null,
                'zoom_passcode'   => $active ? $session->zoom_passcode : null,
            ] : null,

            // Counselor info
            'counselor' => $counselor ? [
                'id'             => $counselor->id,
                'name'           => $counselor->user ? $counselor->user->name : null,
                'specialization' => $counselor->specialization,
                'photo_url'      => $counselor->image_url,
            ] : null,

            // Review (if already submitted)
            'review' => $this->whenLoaded('review', function () {
                return $this->review ? [
                    'id'      => $this->review->id,
                    'rating'  => $this->review->rating,
                    'comment' => $this->review->comment,
                ] : null;
            }),

            'created_at' => $this->created_at ? $this->created_at->toDateTimeString() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toDateTimeString() : null,
        ];
    }
}
