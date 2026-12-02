<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Push\PushTopics;
use F9Web\ApiResponseHelpers;

/**
 * The extra FCM topics the app subscribes to while Job alerts is on, on top
 * of the job topics it builds itself (jobs_all, district_*, category_*, dc_*).
 *
 * Works signed out (guest list) and signed in (Bearer token): the list then
 * adds the gender topic and the user's personal topic.
 */
class PushTopicController extends Controller
{
    use ApiResponseHelpers;

    public function index()
    {
        return $this->respondWithSuccess([
            'data' => [
                'topics' => PushTopics::forUser(auth('sanctum')->user()),
            ],
        ]);
    }
}
