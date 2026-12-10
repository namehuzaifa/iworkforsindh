<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * CNIC, mobile number and NTN: read in whatever form people type them,
 * stored one way, shown one way.
 *
 * - CNIC: stored as 13 digits, shown as 42101-1234567-1.
 * - Mobile: stored as 03001234567, shown as 0300-1234567. +92 300 1234567,
 *   92300..., 300... are read as the same number.
 * - NTN: stored and shown as 1234567-8.
 *
 * Older accounts hold CNICs and numbers in other forms (riders' CNICs have
 * dashes), so the "already registered" checks compare digits only.
 */
class PakistanId
{
    public static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }

    /** "42101-1234567-1" for a 13-digit CNIC, else the text as it is. */
    public static function formatCnic(?string $value): string
    {
        $digits = self::digits($value);

        return strlen($digits) === 13
            ? substr($digits, 0, 5).'-'.substr($digits, 5, 7).'-'.substr($digits, 12)
            : trim((string) $value);
    }

    /** "03001234567" for a Pakistani mobile number, else null. */
    public static function normalizePhone(?string $value): ?string
    {
        $digits = self::digits($value);

        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '92') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^03\d{9}$/', $digits) ? $digits : null;
    }

    /** "0300-1234567" for a mobile number, else the text as it is. */
    public static function formatPhone(?string $value): string
    {
        $phone = self::normalizePhone($value);

        return $phone ? substr($phone, 0, 4).'-'.substr($phone, 4) : trim((string) $value);
    }

    /** "1234567-8" for an 8-digit NTN, else null. */
    public static function normalizeNtn(?string $value): ?string
    {
        $digits = self::digits($value);

        return strlen($digits) === 8 ? substr($digits, 0, 7).'-'.substr($digits, 7) : null;
    }

    /** Whether another account already has this CNIC, in any form. */
    public static function cnicTaken(string $digits, ?int $exceptUserId = null): bool
    {
        return DB::table('users')
            ->whereRaw("REPLACE(REPLACE(nic, '-', ''), ' ', '') = ?", [$digits])
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->exists();
    }

    /**
     * Whether another employer already has this NTN: on a company, or in
     * users.nic, where an employer's NTN is kept (employers give no CNIC).
     */
    public static function ntnTaken(string $ntn, ?int $exceptUserId = null): bool
    {
        $digits = self::digits($ntn);

        return DB::table('companies')
            ->whereRaw("REPLACE(REPLACE(ntn, '-', ''), ' ', '') = ?", [$digits])
            ->when($exceptUserId, fn ($q) => $q->where('user_id', '!=', $exceptUserId))
            ->exists()
            || DB::table('users')
                ->where('role', 'company')
                ->whereRaw("REPLACE(REPLACE(nic, '-', ''), ' ', '') = ?", [$digits])
                ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
                ->exists();
    }

    /** Validation for an employer's NTN, already normalised to 1234567-8. */
    public static function ntnRules(?int $exceptUserId = null, bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'regex:/^\d{7}-\d$/', function ($attribute, $value, $fail) use ($exceptUserId) {
            if (self::ntnTaken((string) $value, $exceptUserId)) {
                $fail(__('This NTN is already registered with another account.'));
            }
        }];
    }

    /** Messages for ntnRules(), for the field name given. */
    public static function ntnMessages(string $field = 'ntn'): array
    {
        return [
            $field.'.required' => __('Enter your company NTN.'),
            $field.'.regex' => __('NTN must be 7 digits and a check digit, e.g. 1234567-8.'),
        ];
    }

    /** Whether another account already has this mobile number, in any form. */
    public static function phoneTaken(string $phone, ?int $exceptUserId = null): bool
    {
        $international = '92'.substr($phone, 1);

        return DB::table('users')
            ->whereRaw("REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', '') IN (?, ?, ?)", [$phone, $international, '00'.$international])
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->exists();
    }

    /**
     * Validation for a CNIC and mobile number given as typed; the values
     * must already be normalised in the request (see normalizeRequest()).
     *
     * @return array{0: array, 1: array} rules and messages
     */
    public static function rules(?int $exceptUserId = null): array
    {
        return [[
            'nic' => ['required', 'digits:13', function ($attribute, $value, $fail) use ($exceptUserId) {
                if (self::cnicTaken((string) $value, $exceptUserId)) {
                    $fail(__('This CNIC is already registered with another account.'));
                }
            }],
            'phone' => ['required', 'regex:/^03\d{9}$/', function ($attribute, $value, $fail) use ($exceptUserId) {
                if (self::phoneTaken((string) $value, $exceptUserId)) {
                    $fail(__('This mobile number is already registered with another account.'));
                }
            }],
        ], [
            'nic.required' => __('Enter your CNIC number.'),
            'nic.digits' => __('CNIC must be 13 digits, e.g. 42101-1234567-1.'),
            'phone.required' => __('Enter your mobile number.'),
            'phone.regex' => __('Enter a Pakistani mobile number, e.g. 0300-1234567.'),
        ]];
    }

    /**
     * The CNIC as digits and the mobile number as 03001234567. A number that
     * is not a mobile number is kept as typed, so the error names it.
     */
    public static function normalizeInput(array $data): array
    {
        if (array_key_exists('nic', $data)) {
            $data['nic'] = self::digits($data['nic']);
        }
        if (array_key_exists('phone', $data)) {
            $data['phone'] = self::normalizePhone($data['phone']) ?? trim((string) $data['phone']);
        }
        if (array_key_exists('ntn', $data) && filled($data['ntn'])) {
            $data['ntn'] = self::normalizeNtn($data['ntn']) ?? trim((string) $data['ntn']);
        }

        return $data;
    }
}
