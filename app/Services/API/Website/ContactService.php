<?php

namespace App\Services\API\Website;

use App\Services\Contact\ContactInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * POST /api/contact: the website's contact form for the app. Same fields and
 * rules as the form; the message goes to Admin > Contact messages and by email
 * to every admin, as the form does.
 * The website's reCAPTCHA can't be shown in the app, so the route is rate
 * limited instead.
 */
class ContactService
{
    public function execute($request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|min:3|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|min:5|max:255',
            'message' => 'required|string|min:10|max:5000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            ContactInbox::receive($validator->validated(), ContactInbox::APP);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => __('Messages cannot be sent right now. Please try again later.'),
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => __('your_contact_mail_has_been_sent'),
        ]);
    }
}
