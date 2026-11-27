<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Egyptian mobile number, however the customer chose to type it.
 *
 * Accepts `01012345678`, `+201012345678`, `00201012345678` and anything
 * with spaces or dashes in it, because all four arrive in practice. The
 * four live networks are 010, 011, 012 and 015 — a landline cannot take
 * the courier's call, so it is rejected.
 */
class EgyptianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::normalise($value) === null) {
            // The key, not the sentence: `translate()` resolves it in
            // the customer's locale, and the project has no published
            // `validation.php` to hang a custom rule message on.
            $fail('orders.invalid_phone')->translate();
        }
    }

    /** Returns the number as `01XXXXXXXXX`, or null when it is not one. */
    public static function normalise(string $value): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        // Strip the international prefix in either of its two spellings.
        $digits = preg_replace('/^(?:00)?20/', '', $digits) ?? $digits;

        if (! str_starts_with($digits, '0')) {
            $digits = '0'.$digits;
        }

        return preg_match('/^01[0125]\d{8}$/', $digits) === 1 ? $digits : null;
    }
}
