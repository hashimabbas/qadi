<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A mobile number the shop can actually reach, however it was typed.
 *
 * This rule used to be `EgyptianPhone` and refused anything else, which
 * turned a Sudanese buyer standing in Cairo with a Sudanese line into a
 * customer the shop would not sell to. The house is Sudanese; so are many
 * of its customers. An order is not less deliverable because the phone the
 * courier rings has another country code in front of it.
 *
 * Two stored shapes, one per number, never both:
 *
 * - Egyptian numbers keep `01XXXXXXXXX`, the shape Egypt writes and reads
 *   them in. It is what goes on the courier's sheet and what a manager
 *   types into the admin's search box, and it is the shape nine orders in
 *   ten arrive in.
 * - Everything else keeps its country code behind a `+`. Without one such
 *   a number cannot be dialled, and the code cannot be inferred:
 *   `0912345678` is an ordinary Sudanese mobile and an equally ordinary
 *   Egyptian typo, and nothing in the digits tells them apart. So a
 *   foreign number is accepted only when it says where it is from.
 */
class MobilePhone implements ValidationRule
{
    /** The four live Egyptian mobile networks. A landline cannot take the courier's call. */
    private const EGYPTIAN = '/^01[0125]\d{8}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::normalise($value) === null) {
            // The key, not the sentence: `translate()` resolves it in
            // the customer's locale, and the project has no published
            // `validation.php` to hang a custom rule message on.
            $fail('orders.invalid_phone')->translate();
        }
    }

    /** Returns the number in its stored shape, or null when it is not one the shop can ring. */
    public static function normalise(string $value): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        // A country code was stated if the number carries a `+` or the
        // `00` that spells the same thing. Record that before stripping
        // it: bare digits are read differently below.
        $stated = str_starts_with(ltrim($value), '+') || str_starts_with($digits, '00');
        $digits = preg_replace('/^00/', '', $digits) ?? $digits;

        // Egypt, in any of the shapes it arrives in — `+20 10…`, `0020
        // 10…`, `10…`, `010…` — collapses to the one the shop stores.
        $egyptian = preg_replace('/^20(?=1[0125]\d{8}$)/', '', $digits) ?? $digits;

        if (preg_match(self::EGYPTIAN, '0'.ltrim($egyptian, '0')) === 1) {
            return '0'.ltrim($egyptian, '0');
        }

        // A foreign number that never said which country it is from. It
        // is not rejected because it is foreign; it is rejected because
        // nobody could dial it. The message asks for the code.
        if (! $stated && str_starts_with($digits, '0')) {
            return null;
        }

        // E.164 allows fifteen digits and no more, and a country code
        // plus a subscriber number does not come to fewer than eight.
        return preg_match('/^[1-9]\d{7,14}$/', $digits) === 1 ? '+'.$digits : null;
    }

    /**
     * The same number as a dialling string: digits, country code, no `+`.
     *
     * WhatsApp and `tel:` both want it this way, and a number stored in
     * the Egyptian shape has a trunk `0` sitting where the code belongs.
     * Left to each caller, this was two lines of `ltrim` in two files
     * that already disagreed.
     */
    public static function dialled(string $stored): string
    {
        return str_starts_with($stored, '+')
            ? substr($stored, 1)
            : '20'.ltrim($stored, '0');
    }
}
