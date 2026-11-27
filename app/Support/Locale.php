<?php

declare(strict_types=1);

namespace App\Support;

use App\Http\Middleware\SetLocale;

/**
 * Where a storefront URL points, in the language the visitor is reading.
 *
 * The storefront is registered twice — Arabic at the root, English under
 * `/en` with `en.`-prefixed route names. This is the one place that knows
 * that, so controllers and mailables name a route and nothing else.
 */
class Locale
{
    public static function current(): string
    {
        return in_array(app()->getLocale(), SetLocale::SUPPORTED, true)
            ? app()->getLocale()
            : SetLocale::DEFAULT;
    }

    public static function isRtl(?string $locale = null): bool
    {
        return ($locale ?? self::current()) === 'ar';
    }

    /** @param  array<string, mixed>  $parameters */
    public static function route(string $name, array $parameters = [], ?string $locale = null): string
    {
        $locale ??= self::current();

        return route(self::routeName($name, $locale), $parameters);
    }

    public static function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= self::current();

        return $locale === SetLocale::DEFAULT
            ? $name
            : $locale.'.'.$name;
    }

    /**
     * The path prefix the front end puts in front of its own links.
     *
     * Empty for Arabic, `/en` for English — the same rule the routes
     * follow, handed to React once in the shared props.
     */
    public static function prefix(?string $locale = null): string
    {
        return ($locale ?? self::current()) === SetLocale::DEFAULT
            ? ''
            : '/'.($locale ?? self::current());
    }
}
