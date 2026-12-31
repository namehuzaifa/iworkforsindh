<?php

namespace App\Services\Contact;

use App\Models\Admin;
use App\Notifications\Admin\NewContactMessageNotification;
use App\Services\Admin\AdminCounts;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Modules\Contact\Entities\Contact;
use Modules\Contact\Notifications\ContactNotification;

/**
 * A message from the "Contact us" form. It is kept for the admin panel
 * (Contact messages) first and emailed to the admins after that, so it is not
 * lost when the mail server is down.
 */
class ContactInbox
{
    public const WEBSITE = 'website';

    public const APP = 'app';

    /** @param array{name: string, email: string, subject: string, message: string} $data */
    public static function receive(array $data, string $source): Contact
    {
        $data = Arr::only($data, ['name', 'email', 'subject', 'message']);
        $message = Contact::create($data + ['source' => $source]);
        AdminCounts::forget();

        foreach (Admin::all() as $admin) {
            rescue(fn () => $admin->notify(new NewContactMessageNotification($message)));
        }

        if (self::mailIsSetUp()) {
            foreach (Admin::all() as $admin) {
                rescue(fn () => $admin->notify(new ContactNotification($data + ['token' => Str::random(12)])));
            }
        }

        return $message;
    }

    private static function mailIsSetUp(): bool
    {
        return config('mail.default') !== 'smtp'
            || (config('mail.mailers.smtp.host') && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password') && config('mail.from.address'));
    }
}
