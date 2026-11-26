<?php

use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/*
 * The public catalogue. `shop` lists and filters; `products/{slug}` is a
 * single fragrance. Both only ever serve published products — the scope
 * lives in the query, not in the view.
 */
Route::get('shop', ShopController::class)->name('shop');
Route::get('products/{slug}', ProductController::class)->name('products.show');

/*
 * The bag. Open to guests as well as customers: a visitor's bag lives
 * against a token in their session and is merged into their own bag when
 * they sign in.
 */
Route::controller(CartController::class)->group(function () {
    Route::get('cart', 'show')->name('cart');
    Route::post('cart', 'store')->name('cart.store');
    Route::patch('cart/items/{item}', 'update')->name('cart.items.update');
    Route::delete('cart/items/{item}', 'destroy')->name('cart.items.destroy');
    Route::delete('cart', 'clear')->name('cart.clear');
    Route::put('cart/governorate', 'setGovernorate')->name('cart.governorate');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
