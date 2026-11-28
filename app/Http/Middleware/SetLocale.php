<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which language the storefront speaks.
 *
 * English lives at the root — `/shop` — and Arabic under `/ar/shop`. That
 * is the client's call, taken on 2026-11-28; it was the other way round
 * until then, and `DECISIONS.md` 18 records what the swap cost.
 *
 * A locale in the URL and nowhere else means a page can be shared, bookmarked
 * and indexed in the language it was read in. The cookie is written for a
 * returning visitor's sake but nothing reads it yet: `/` always answers in
 * the default language, which is what keeps the root cacheable.
 */
class SetLocale
{
    /** The site's own language first, the translation second. */
    public const SUPPORTED = ['en', 'ar'];

    /** English is the shop's shop window and sits at the root. */
    public const DEFAULT = 'en';

    /** Arabic is still fully translated; it lives under its own prefix. */
    public const SECONDARY = 'ar';

    public const COOKIE = 'qadi_locale';

    public function handle(Request $request, Closure $next): Response
    {
        // The route name says which group matched: the secondary group
        // carries an `ar.` prefix, everything else is the English root.
        $locale = str_starts_with((string) $request->route()?->getName(), self::SECONDARY.'.')
            ? self::SECONDARY
            : self::DEFAULT;

        app()->setLocale($locale);

        $response = $next($request);

        // A year: a customer's language is not a session preference.
        return $response->withCookie(cookie()->forever(self::COOKIE, $locale));
    }
}
