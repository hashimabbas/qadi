<?php

declare(strict_types=1);

namespace App\Support;

use NumberFormatter;

/**
 * Formats prices for display.
 *
 * Prices are stored as exact DECIMAL strings; this only ever formats
 * them, never does arithmetic on floats.
 */
class Money
{
    public const CURRENCY = 'EGP';

    /**
     * Both locales render Western digits on purpose.
     *
     * `ar-EG` would otherwise produce Arabic-Indic numerals (٢٤٠٠), which
     * Egyptian e-commerce does not use for prices — the `-u-nu-latn`
     * extension keeps the digits Latin while leaving the currency symbol,
     * grouping and placement correct for Arabic.
     */
    private const LOCALES = [
        'ar' => 'ar-EG-u-nu-latn',
        'en' => 'en-EG',
    ];

    /** @return array{amount: string, formatted: string} */
    public static function payload(string|float|int|null $amount, ?string $locale = null): ?array
    {
        if ($amount === null) {
            return null;
        }

        return [
            'amount' => (string) $amount,
            'formatted' => self::format($amount, $locale),
        ];
    }

    public static function format(string|float|int $amount, ?string $locale = null): string
    {
        $formatter = new NumberFormatter(
            self::LOCALES[$locale ?? app()->getLocale()] ?? self::LOCALES['en'],
            NumberFormatter::CURRENCY,
        );

        // Perfume is priced in whole pounds; trailing ".00" is noise.
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);

        return (string) $formatter->formatCurrency((float) $amount, self::CURRENCY);
    }
}
