<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * The shop's own details: the bank account printed at checkout, the
 * WhatsApp number that receives payment notices, how long an unpaid
 * transfer holds stock.
 *
 * These are the client's facts, not the developer's, so they live in the
 * database and are edited in the admin panel. `config/` would need a
 * deploy, and a deploy is exactly what the client cannot do.
 */
class Settings
{
    private const CACHE_KEY = 'qadi.settings';

    /** Everything a checkout page needs, with safe empty defaults. */
    public const DEFAULTS = [
        'whatsapp_number' => '',
        'bank_name' => '',
        'bank_account_name' => '',
        'bank_account_number' => '',
        'bank_iban' => '',
        // The client has not fixed this yet; 48 hours is the usual answer
        // and is the number the roadmap quotes.
        'payment_hold_hours' => 48,

        // Quoted by the privacy policy and the terms, so a change here
        // cannot leave those pages contradicting the checkout.
        'shop_name' => 'QADI',
        'contact_email' => '',
        'contact_phone' => '',
        'returns_days' => 14,
        'legal_updated' => '',
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        /** @var array<string, mixed> $stored */
        $stored = Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::query()->pluck('value', 'key')->all(),
        );

        return [...self::DEFAULTS, ...$stored];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function string(string $key): string
    {
        $value = self::get($key);

        return is_scalar($value) ? (string) $value : '';
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    /** @param  array<string, mixed>  $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        self::forget();
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The shop's WhatsApp number as WhatsApp wants it: digits only, no
     * plus sign, no spaces. Empty when the client has not given one, and
     * the checkout then shows the bank details without a button.
     *
     * The country code is not optional, and nothing tells you when it is
     * missing: WhatsApp opens on a chat with nobody rather than refusing
     * the link. Staff type the number the way Egypt writes it —
     * `01000465388` — so the trunk `0` is translated here, where the one
     * caller is, and not left to whoever fills the admin field.
     */
    public static function whatsappNumber(): string
    {
        $digits = preg_replace('/\D/', '', self::string('whatsapp_number')) ?? '';

        // `00` is the other spelling of `+`, and WhatsApp wants neither.
        $digits = preg_replace('/^00/', '', $digits) ?? $digits;

        // Only the four live Egyptian networks, so a number that already
        // carries another country code — the house's Sudanese line, say —
        // is left exactly as it was given.
        return preg_match('/^01[0125]\d{8}$/', $digits) === 1
            ? '20'.substr($digits, 1)
            : $digits;
    }

    public static function hasBankDetails(): bool
    {
        return self::string('bank_account_number') !== ''
            || self::string('bank_iban') !== '';
    }
}
