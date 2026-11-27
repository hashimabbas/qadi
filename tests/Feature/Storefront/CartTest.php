<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function variant(float $price = 1000, int $stock = 10, bool $backorder = false): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => $price,
            'stock_quantity' => $stock,
            'allow_backorder' => $backorder,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    /* ---------------------------------------------------------------- */
    /* Adding */
    /* ---------------------------------------------------------------- */

    public function test_a_guest_can_add_a_fragrance_to_their_bag(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2])
            ->assertRedirect();

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('cart/index')
                ->has('cart.items', 1)
                ->where('cart.items.0.quantity', 2)
                ->where('cart.totalQuantity', 2)
                ->where('cart.totals.subtotal.amount', '2000'),
        );
    }

    /**
     * The toast has to ride Inertia's flash channel, which is a sibling
     * of `props` on the page object. Flashing it to a plain session key
     * named "flash" looks identical in PHP and is never shared into the
     * page, so the browser shows nothing at all.
     */
    public function test_adding_to_the_bag_flashes_a_toast_onto_the_next_page(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id])->assertRedirect();

        $flash = $this->get('/cart')->viewData('page')['flash'] ?? null;

        $this->assertSame('success', $flash['toast']['type'] ?? null);
        $this->assertSame(__('cart.added'), $flash['toast']['message'] ?? null);
    }

    public function test_quantities_arriving_as_strings_are_accepted(): void
    {
        $variant = $this->variant();

        // Regression guard. A browser form posts every field as a string;
        // `validate`'s `integer` rule checks the value but does not cast
        // it, so passing it straight to a typed signature blew up in the
        // browser while tests that passed real ints stayed green.
        $this->post('/cart', ['variant' => (string) $variant->id, 'quantity' => '2'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item = Cart::first()->items()->first();

        $this->patch("/cart/items/{$item->id}", ['quantity' => '4'])
            ->assertSessionHasNoErrors();

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.items.0.quantity', 4),
        );
    }

    public function test_adding_the_same_size_twice_raises_the_quantity(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 3]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('cart.items', 1)
                ->where('cart.items.0.quantity', 5),
        );
    }

    public function test_the_quantity_is_capped_at_available_stock(): void
    {
        $variant = $this->variant(stock: 3);

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 10]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.items.0.quantity', 3),
        );
    }

    public function test_a_line_cannot_exceed_the_per_line_maximum(): void
    {
        $variant = $this->variant(stock: 500, backorder: true);

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 10]);
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 10]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.items.0.quantity', CartService::MAX_PER_LINE),
        );
    }

    public function test_a_sold_out_fragrance_cannot_be_added(): void
    {
        $variant = $this->variant(stock: 0);

        $this->post('/cart', ['variant' => $variant->id]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    public function test_a_withdrawn_fragrance_cannot_be_added(): void
    {
        $variant = $this->variant();
        $variant->product->update(['is_active' => false]);

        $this->post('/cart', ['variant' => $variant->id]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Changing */
    /* ---------------------------------------------------------------- */

    public function test_a_line_quantity_can_be_changed(): void
    {
        $variant = $this->variant();
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);

        $item = Cart::first()->items()->first();

        $this->patch("/cart/items/{$item->id}", ['quantity' => 4]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.items.0.quantity', 4),
        );
    }

    public function test_setting_a_quantity_to_zero_removes_the_line(): void
    {
        $variant = $this->variant();
        $this->post('/cart', ['variant' => $variant->id]);

        $item = Cart::first()->items()->first();

        $this->patch("/cart/items/{$item->id}", ['quantity' => 0]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    public function test_a_line_can_be_removed_and_the_bag_emptied(): void
    {
        $a = $this->variant();
        $b = $this->variant();

        $this->post('/cart', ['variant' => $a->id]);
        $this->post('/cart', ['variant' => $b->id]);

        $first = Cart::first()->items()->first();
        $this->delete("/cart/items/{$first->id}");

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->has('cart.items', 1),
        );

        $this->delete('/cart');

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Security */
    /* ---------------------------------------------------------------- */

    public function test_a_visitor_cannot_touch_someone_elses_bag(): void
    {
        // Another shopper's bag, built in its own session.
        $variant = $this->variant();
        $other = Cart::create(['token' => 'someone-elses-token']);
        $item = $other->items()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        // Cart item ids are sequential and guessable; the route must not
        // accept one that belongs to a different bag.
        $this->patch("/cart/items/{$item->id}", ['quantity' => 9])
            ->assertNotFound();

        $this->delete("/cart/items/{$item->id}")->assertNotFound();

        $this->assertSame(1, $item->refresh()->quantity);
    }

    /* ---------------------------------------------------------------- */
    /* Shipping */
    /* ---------------------------------------------------------------- */

    public function test_shipping_is_unknown_until_a_governorate_is_chosen(): void
    {
        $this->post('/cart', ['variant' => $this->variant(price: 1000)->id]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                // Null, not zero: "not chosen" must not read as "free".
                ->where('cart.totals.shipping', null)
                ->where('cart.totals.total.amount', '1000'),
        );
    }

    public function test_choosing_a_governorate_adds_its_delivery_fee(): void
    {
        $cairo = Governorate::factory()->create([
            'code' => 'cairo',
            'shipping_fee' => 50,
            'delivery_days_min' => 1,
            'delivery_days_max' => 2,
        ]);

        $this->post('/cart', ['variant' => $this->variant(price: 1000)->id]);
        $this->put('/cart/governorate', ['governorate' => $cairo->code]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.governorate.code', 'cairo')
                ->where('cart.totals.shipping.amount', '50')
                ->where('cart.totals.total.amount', '1050'),
        );
    }

    public function test_an_inactive_governorate_is_rejected(): void
    {
        $closed = Governorate::factory()->create(['is_active' => false]);

        $this->put('/cart/governorate', ['governorate' => $closed->code])
            ->assertSessionHasErrors('governorate');
    }

    public function test_the_governorate_list_offers_every_active_one(): void
    {
        Governorate::factory()->count(3)->create();
        Governorate::factory()->create(['is_active' => false]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->has('governorates', 3),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Stock falling while the bag sits */
    /* ---------------------------------------------------------------- */

    public function test_a_bag_is_trimmed_when_stock_falls_below_it(): void
    {
        $variant = $this->variant(stock: 5);

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 5]);

        // Someone else buys four while this bag sits.
        $variant->update(['stock_quantity' => 1]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('cart.items.0.quantity', 1),
        );
    }

    public function test_a_line_disappears_when_the_fragrance_sells_out(): void
    {
        $variant = $this->variant(stock: 2);

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);

        $variant->update(['stock_quantity' => 0]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    public function test_a_line_disappears_when_the_fragrance_is_withdrawn(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        $variant->product->update(['is_active' => false]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Signing in */
    /* ---------------------------------------------------------------- */

    public function test_a_guest_bag_is_merged_into_the_customers_own_on_login(): void
    {
        $guestOnly = $this->variant();
        $shared = $this->variant();

        // The customer already had a bag from a previous visit.
        $user = User::factory()->create();
        $own = Cart::create(['user_id' => $user->id]);
        $own->items()->create(['product_variant_id' => $shared->id, 'quantity' => 2]);

        // Now they browse as a guest and add two more things.
        $this->post('/cart', ['variant' => $guestOnly->id, 'quantity' => 1]);
        $this->post('/cart', ['variant' => $shared->id, 'quantity' => 3]);

        $this->actingAs($user);
        event(new Login('web', $user, false));

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('cart.items', 2)
                // Quantities are added together, nothing is lost.
                ->where('cart.totalQuantity', 6),
        );

        $this->assertSame(1, Cart::count());
    }

    public function test_the_header_badge_counts_the_bag(): void
    {
        $variant = $this->variant();

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cartCount', 0),
        );

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 3]);

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cartCount', 3),
        );
    }

    public function test_browsing_does_not_create_an_empty_bag(): void
    {
        $this->get('/shop')->assertSuccessful();
        $this->get('/')->assertSuccessful();

        $this->assertSame(0, Cart::count());
    }
}
