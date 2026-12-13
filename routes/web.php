<?php

use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LegalController;
use App\Http\Controllers\Storefront\OrderLookupController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ShopController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * The storefront, registered twice.
 *
 * English sits at the root — `/shop` — and Arabic lives under `/ar/shop`.
 * The language is in the URL and nowhere else, so a page can be shared,
 * bookmarked and indexed in the language it was read in.
 *
 * Why two groups rather than one `{locale?}` prefix: an optional route
 * parameter only matches at the *end* of a URI, so `{locale?}/shop`
 * cannot match `/shop`. The prefixed group's names carry an `ar.` prefix;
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
     * The house. No controller: the page takes no data, and a controller
     * that only calls `Inertia::render` is a file to keep in step for
     * nothing. Its words are in `storefront.php` with the rest.
     */
    Route::inertia('about', 'about/index')->name('about');

    /*
     * The two pages the checkout's consent line points at. Public, and
     * reachable in both languages like everything else.
     */
    Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
    Route::get('terms', [LegalController::class, 'terms'])->name('terms');

    /*
     * Contact. The header and the footer have pointed here since the
     * storefront was built. The POST is throttled because it is the only
     * public endpoint that writes a row with no cart and no purchase
     * behind it — five a minute is far above a human and far below a
     * script. The limit is per IP and per route, so a shared office
     * connection cannot be locked out by the shop's other pages.
     */
    Route::controller(ContactController::class)->group(function (): void {
        Route::get('contact', 'show')->name('contact');
        Route::post('contact', 'store')
            ->middleware('throttle:5,1')
            ->name('contact.store');
    });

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
     * Finding an order again, with no account: a phone number, and
     * optionally the order number. Registered *before* `orders/{order}`
     * — Laravel matches in order, so the other way round `/orders/track`
     * is read as an order numbered "track" and 404s.
     *
     * Throttled per IP as well as per phone number inside the controller:
     * this is the one public endpoint that reads somebody's record rather
     * than writing a new one. Eight tries in ten minutes is far above a
     * customer with a typo and far below a script.
     */
    Route::controller(OrderLookupController::class)->group(function (): void {
        Route::get('orders/track', 'show')->name('orders.track');
        Route::post('orders/track', 'lookup')
            ->middleware('throttle:8,10')
            ->name('orders.track.lookup');
    });

    /*
     * Checkout and orders. Open to guests: an order carries its own copy
     * of who to deliver to, and a guest proves ownership of the
     * confirmation page with the token in its URL, or with the session
     * that placed it or looked it up.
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

/*
 * English lived under `/en` until 2026-11-28 and those URLs were public,
 * so they are sent to their new home rather than left to 404. Permanently,
 * so a search engine hands the old address's standing to the new one.
 *
 * The Arabic pages get no such courtesy and cannot: their old paths — `/shop`
 * and the rest — are the English ones today, so there is nothing to redirect
 * them from. `DECISIONS.md` 18.
 */
Route::get('en/{path?}', function (Request $request, ?string $path = null): RedirectResponse {
    // A closure rather than `Route::permanentRedirect`, which drops the
    // query string — and a shop link is mostly query string.
    $query = $request->getQueryString();

    return redirect('/'.($path ?? '').($query !== null ? '?'.$query : ''), 301);
})->where('path', '.*');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
