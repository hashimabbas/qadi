<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\NeedsAttention;
use App\Filament\Widgets\ShopPulse;
use App\Support\Brand;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The QADI back office.
 *
 * Dressed in the brand's midnight navy and Arabian Gold so staff move
 * between the storefront and the admin without a jarring change of
 * register. Like the storefront, it runs dark only — the light variant is
 * switched off rather than left for each user to toggle.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('QADI')
            // Filament renders no icon link at all when none is set, so
            // the browser falls back to whatever `/favicon.ico` it has
            // cached — which, on a machine that saw the starter kit, is
            // Laravel's. Naming it here is what puts the house's mark on
            // the back office's tab. `Brand::icon()` carries the version.
            ->favicon(Brand::icon())
            // The wordmark itself above the sidebar, generated from the
            // same paths the storefront draws — not the brand name set in
            // the panel's default type.
            ->brandLogo('/brand-wordmark.svg?v='.Brand::VERSION)
            ->brandLogoHeight('1.6rem')
            // Without this, a form that fails partway — say a duplicate SKU
            // on the second bottle size — leaves the product and the first
            // size already committed, and the editor is told it failed.
            // Every create and update now runs in one transaction.
            ->databaseTransactions()
            ->defaultThemeMode(ThemeMode::Dark)
            ->colors([
                // Arabian Gold as the action colour, Midnight Navy as the
                // neutral so panels and tables sit on the brand ground.
                'primary' => Color::hex('#C58F47'),
                'gray' => Color::hex('#153A67'),
                'danger' => Color::hex('#A3243C'),
                'info' => Color::hex('#1D4B85'),
                'success' => Color::hex('#3F8F6B'),
                'warning' => Color::hex('#DEC6AC'),
            ])
            ->font('Archivo')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                // Order matters: what needs doing, then how the shop is
                // doing, then a way into the orders themselves. The greeting
                // card goes last — it is the least useful thing on the page,
                // and until now it was the only thing on it.
                NeedsAttention::class,
                ShopPulse::class,
                LatestOrders::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
