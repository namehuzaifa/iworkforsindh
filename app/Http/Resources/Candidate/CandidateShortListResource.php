<?php

namespace App\Http\Resources\Candidate;

use Illuminate\Http\Resources\Json\JsonResource;

class CandidateShortListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // without a login: initials and no email, the same as on the website
        $guest = ! auth('sanctum')->check();

        return [
            'id' => $this->id,
            'experience' => $this->experience?->name,
            'profession' => $this->profession?->name,
            'username' => $this->user?->username,
            'email' => $guest ? '' : $this->user?->email,
            'role' => $this->user?->role,
            'name' => $guest ? initials_only($this->user?->name) : $this->user?->name,
            'title' => $this->title,
            'country' => $this->country,
            'photo_url' => $this->photo,
            'bookmarked' => $this->bookmarked ? true : false,
        ];
    }
}
