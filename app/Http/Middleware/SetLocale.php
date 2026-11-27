<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which language the storefront speaks.
 *
 * Arabic lives at the root — `/shop` — and English under `/en/shop`. The
 * shop's customers read Arabic; English is the translation, and that
 * ordering is the same one the brand book and the admin panel use.
 *
 * A locale in the URL and nowhere else means a page can be shared, bookmarked
 * and indexed in the language it was read in. The cookie only decides where
 * `/` sends a returning visitor who typed the bare domain.
 */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    /** Arabic is the shop's own language and sits at the root. */
    public const DEFAULT = 'ar';

    /** English is the translation and lives under its own prefix. */
    public const SECONDARY = 'en';

    public const COOKIE = 'qadi_locale';

    public function handle(Request $request, Closure $next): Response
    {
        // The route name says which group matched: the English group
        // carries an `en.` prefix, everything else is the Arabic root.
        $locale = str_starts_with((string) $request->route()?->getName(), self::SECONDARY.'.')
            ? self::SECONDARY
            : self::DEFAULT;

        app()->setLocale($locale);

        $response = $next($request);

        // A year: a customer's language is not a session preference.
        return $response->withCookie(cookie()->forever(self::COOKIE, $locale));
    }
}
