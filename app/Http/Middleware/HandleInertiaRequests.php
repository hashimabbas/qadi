<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',

            /*
             * The storefront speaks through these three.
             *
             * `translations` is the whole `storefront` group, sent as
             * one object rather than page by page: the alternative is
             * every controller listing the strings its page happens to
             * use, which drifts the moment a component moves.
             */
            /*
             * A closure, like the others: Inertia's middleware calls
             * `share()` on the way *in*, before the route's own
             * middleware has run, so reading the locale eagerly here
             * would report the application default on every page.
             */
            'locale' => fn (): array => [
                'current' => Locale::current(),
                'direction' => Locale::isRtl() ? 'rtl' : 'ltr',
                // What React puts in front of its own links: '' or '/ar'.
                'prefix' => Locale::prefix(),
                'supported' => array_map(
                    fn (string $locale): array => [
                        'code' => $locale,
                        'prefix' => Locale::prefix($locale),
                        'label' => __('storefront.language.'.$locale),
                    ],
                    SetLocale::SUPPORTED,
                ),
            ],

            'translations' => fn (): array => Lang::get('storefront'),

            // The header badge. A closure so the bag is only queried on
            // pages that read it, and `find` rather than `current` so
            // merely browsing never creates an empty bag row.
            'cartCount' => fn (): int => app(CartService::class)
                ->find($request->user())
                ?->totalQuantity() ?? 0,
        ];
    }
}
