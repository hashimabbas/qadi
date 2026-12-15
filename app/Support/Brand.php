<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Where the house's artwork is, and which issue of it.
 *
 * A favicon is cached harder than anything else a browser holds. The
 * icons were replaced, the server served the new ones, and the tab still
 * drew Laravel's logo — because the URL had not changed and nothing had
 * asked the browser to look again. The version in the query string is
 * what asks. Bump it whenever the artwork is reissued; it is the whole
 * reason this class exists.
 *
 * Root-relative, never built from `APP_URL`: the same reasoning as the
 * public disk's URLs in `config/filesystems.php` — an absolute URL is
 * wrong the moment the site answers on a host nobody wrote down.
 */
class Brand
{
    /** Raised by hand when an icon or the card is redrawn. */
    public const VERSION = '2';

    public static function icon(): string
    {
        return self::versioned('favicon.svg');
    }

    /** The old format, for the browsers that still ask for it by name. */
    public static function legacyIcon(): string
    {
        return self::versioned('favicon.ico');
    }

    public static function appleTouchIcon(): string
    {
        return self::versioned('apple-touch-icon.png');
    }

    public static function manifest(): string
    {
        return self::versioned('site.webmanifest');
    }

    /** The 1200x630 card a shared link shows. */
    public static function card(): string
    {
        // Absolute here and only here: a crawler reads `og:image` out of
        // context and cannot resolve a path against the page it came from.
        return url('/images/og-card.png').'?v='.self::VERSION;
    }

    private static function versioned(string $file): string
    {
        return '/'.$file.'?v='.self::VERSION;
    }
}
