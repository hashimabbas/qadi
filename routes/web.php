<?php

use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LegalController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ShopController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
 * The storefront, registered twice.
 *
 * Arabic sits at the root — `/shop` — because that is what the shop's
 * customers read; English is the translation and lives under `/en/shop`.
 * The language is in the URL and nowhere else, so a page can be shared,
 * bookmarked and indexed in the language it was read in.
 *
 * Why two groups rather than one `{locale?}` prefix: an optional route
 * parameter only matches at the *end* of a URI, so `{locale?}/shop`
 * cannot match `/shop`. The English group's names carry an `en.` prefix;
 * `App\Support\Locale::route()` picks the right one for the current
 * language, so no controller has to think about it.
 */
$storefront = function (): void {
    Route::get('/', HomeController::class)->name('home');

    /*
     * The public catalogue. `shop` lists and filters; `products/{slug}`
     * is a single fragrance. Both only ever serve published products —
     * the scope lives in the query, not in the view.
     */
    Route::get('shop', ShopController::class)->name('shop');
    Route::get('products/{slug}', ProductController::class)->name('products.show');

    /*
     * The two pages the checkout's consent line points at. Public, and
     * reachable in both languages like everything else.
     */
    Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
    Route::get('terms', [LegalController::class, 'terms'])->name('terms');

    /*
     * The bag. Open to guests as well as customers: a visitor's bag
     * lives against a token in their session and is merged into their
     * own bag when they sign in.
     */
    Route::controller(CartController::class)->group(function (): void {
        Route::get('cart', 'show')->name('cart');
        Route::post('cart', 'store')->name('cart.store');
        Route::patch('cart/items/{item}', 'update')->name('cart.items.update');
        Route::delete('cart/items/{item}', 'destroy')->name('cart.items.destroy');
        Route::delete('cart', 'clear')->name('cart.clear');
        Route::put('cart/governorate', 'setGovernorate')->name('cart.governorate');
    });

    /*
     * Checkout and orders. Open to guests: an order carries its own copy
     * of who to deliver to, and a guest proves ownership of the
     * confirmation page with the token in its URL or with the session
     * that placed it.
     */
    Route::controller(CheckoutController::class)->group(function (): void {
        Route::get('checkout', 'show')->name('checkout');
        Route::post('checkout', 'store')->name('checkout.store');
        Route::get('orders/{order}', 'confirmation')->name('orders.show');
        Route::post('orders/{order}/transfer', 'transferSent')->name('orders.transfer');
    });
};

Route::middleware(SetLocale::class)->group($storefront);

Route::middleware(SetLocale::class)
    ->prefix(SetLocale::SECONDARY)
    ->name(SetLocale::SECONDARY.'.')
    ->group($storefront);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
