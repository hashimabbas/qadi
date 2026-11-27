<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The gift box: a second, higher price for the same bottle.
 *
 * What these guard is that the two prices never blur into each other —
 * a boxed line must be charged the boxed price, a bare line the bare
 * one, and a box that does not exist must not be sellable at all.
 */
class GiftBoxTest extends TestCase
{
    use RefreshDatabase;

    private function variant(float $price = 2000, ?float $boxPrice = 2400): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => $price,
            'box_price' => $boxPrice,
            'stock_quantity' => 10,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    /* ---------------------------------------------------------------- */
    /* The product page */
    /* ---------------------------------------------------------------- */

    public function test_the_product_page_quotes_both_prices(): void
    {
        $variant = $this->variant();

        $this->get('/products/'.$variant->product->slug)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('product.variants.0.price.amount', '2000.00')
                ->where('product.variants.0.boxPrice.amount', '2400.00')
                // The difference is sent ready-made so the page never
                // does money arithmetic in JavaScript.
                ->where('product.variants.0.boxSurcharge.amount', '400'),
        );
    }

    public function test_a_size_without_a_box_sends_no_box_price(): void
    {
        $variant = $this->variant(boxPrice: null);

        $this->get('/products/'.$variant->product->slug)->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('product.variants.0.boxPrice', null)
                ->where('product.variants.0.boxSurcharge', null),
        );
    }

    public function test_a_catalogue_card_carries_the_boxed_price(): void
    {
        $variant = $this->variant();

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('products.data.0.price.amount', '2000.00')
                ->where('products.data.0.boxPrice.amount', '2400.00'),
        );
    }

    /* ---------------------------------------------------------------- */
    /* The bag */
    /* ---------------------------------------------------------------- */

    public function test_choosing_the_box_charges_the_boxed_price(): void
    {
        $variant = $this->variant();

        $this->post('/cart', [
            'variant' => $variant->id,
            'quantity' => 2,
            'with_box' => true,
        ])->assertRedirect();

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.items.0.withBox', true)
                ->where('cart.items.0.variant.price.amount', '2400.00')
                ->where('cart.items.0.variant.basePrice.amount', '2000.00')
                ->where('cart.totals.subtotal.amount', '4800'),
        );
    }

    public function test_boxed_and_bare_are_separate_lines(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true]);
        $this->post('/cart', ['variant' => $variant->id, 'with_box' => false]);

        // Two lines of the same size, not one line of two bottles: they
        // cost different amounts and are removed independently.
        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('cart.items', 2)
                ->where('cart.totalQuantity', 2)
                ->where('cart.totals.subtotal.amount', '4400'),
        );
    }

    public function test_adding_the_same_boxed_line_twice_raises_its_quantity(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true]);
        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('cart.items', 1)
                ->where('cart.items.0.quantity', 2),
        );
    }

    /**
     * A browser posts an unticked checkbox as the string "false", or as
     * "0", both of which are truthy when cast with `(bool)`. The bag
     * would then charge for a box nobody asked for.
     */
    public function test_a_falsy_string_does_not_buy_a_box(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => 'false']);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.items.0.withBox', false)
                ->where('cart.items.0.variant.price.amount', '2000.00'),
        );
    }

    public function test_a_box_that_does_not_exist_cannot_be_bought(): void
    {
        $variant = $this->variant(boxPrice: null);

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true])
            ->assertRedirect();

        $this->assertSame(0, Cart::query()->first()?->items()->count() ?? 0);

        // And the customer is told why. The message has to survive the
        // redirect onto the next page, which is where this used to fail
        // silently — see TRAPS.md.
        $this->assertSame(
            'error',
            $this->get('/cart')->viewData('page')['flash']['toast']['type'] ?? null,
        );
    }

    /**
     * Stock can fall while a bag sits, and so can the box: staff may
     * clear the boxed price on a size that is still on sale bare.
     * Charging the bare price instead would change what the customer
     * chose, so the line goes and they are told.
     */
    public function test_a_withdrawn_box_drops_the_line_and_says_so(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true]);

        $variant->update(['box_price' => null]);

        $response = $this->get('/cart');

        $response->assertInertia(
            fn (AssertableInertia $page) => $page->has('cart.items', 0),
        );

        // Inertia's flash rides beside `props` on the page object, not
        // inside it, so `assertInertia` cannot see it — it reads props.
        $this->assertSame(
            'warning',
            $response->viewData('page')['flash']['toast']['type'] ?? null,
        );
    }
}
