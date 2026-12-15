<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * `/orders/track` — finding an order again with no account.
 *
 * The case this exists for: a guest places a bank-transfer order, closes
 * the tab, and comes back after the session has expired. The token is in
 * the lost URL and most buyers give no email, so without this page the
 * order is unreachable — they can neither read the account number nor
 * tell the shop the transfer has gone out.
 *
 * The phone number is therefore the key and the order number only
 * narrows. What that buys in reach it costs in exposure, so half of what
 * is asserted here is about what the page refuses to say.
 */
class OrderLookupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * An order with one bottle on it.
     *
     * The line matters only because the list counts items; there is no
     * `OrderItem` factory, and an order's line is a frozen copy rather
     * than a reference, so it is written out.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function order(string $phone = '01012345678', array $overrides = []): Order
    {
        $order = Order::factory()->create(array_merge([
            'customer_phone' => $phone,
        ], $overrides));

        $variant = ProductVariant::factory()->create(['size_ml' => 50, 'price' => 2000]);

        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => ['en' => 'Oud Royale', 'ar' => 'عود رويال'],
            'sku' => $variant->sku,
            'size_ml' => 50,
            'with_box' => false,
            'quantity' => 1,
            'unit_price' => 2000,
            'line_total' => 2000,
        ]);

        return $order;
    }

    /* ---------------------------------------------------------------- */
    /* Finding */
    /* ---------------------------------------------------------------- */

    public function test_the_page_answers_in_both_languages(): void
    {
        foreach (['/orders/track', '/ar/orders/track'] as $path) {
            $this->get($path)->assertSuccessful()->assertInertia(
                fn (AssertableInertia $page) => $page
                    ->component('orders/track')
                    ->where('orders', []),
            );
        }
    }

    public function test_a_phone_number_alone_finds_the_order(): void
    {
        $order = $this->order();

        $this->post('/orders/track', ['phone' => '01012345678'])
            ->assertRedirect('/orders/'.$order->number);

        // And the order opens with no token in the URL, because the
        // session now carries what the phone number proved.
        $this->get('/orders/'.$order->number)->assertSuccessful();
    }

    /**
     * However the number was typed.
     *
     * `+20`, `0020` and spaces all arrive in practice, and the order
     * stored one normalised shape — so the lookup has to normalise too
     * or it misses its own data.
     */
    public function test_the_phone_is_matched_in_any_shape_it_is_typed(): void
    {
        $order = $this->order('01012345678');

        foreach (['+20 101 234 5678', '00201012345678', '0101-234-5678'] as $typed) {
            $this->flushSession();
            RateLimiter::clear('order-lookup:01012345678');

            $this->post('/orders/track', ['phone' => $typed])
                ->assertRedirect('/orders/'.$order->number);
        }
    }

    public function test_the_order_number_narrows_the_search(): void
    {
        $this->order();
        $wanted = $this->order(overrides: ['placed_at' => now()->subDay()]);

        $this->post('/orders/track', [
            'phone' => '01012345678',
            // Read off a screen, not copied: no dash, no prefix.
            'number' => str_replace('QD-', '', $wanted->number),
        ])->assertRedirect('/orders/'.$wanted->number);
    }

    /**
     * Several orders become a list rather than a guess.
     *
     * The POST redirects to the page instead of rendering its own
     * result, so a refresh shows the same list rather than repeating the
     * search — the session is what carries it.
     */
    public function test_a_repeat_customer_gets_a_list_newest_first(): void
    {
        $older = $this->order(overrides: ['placed_at' => now()->subWeek()]);
        $newer = $this->order(overrides: ['placed_at' => now()]);

        $this->post('/orders/track', ['phone' => '01012345678'])
            ->assertRedirect('/orders/track');

        $this->get('/orders/track')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('orders', 2)
                ->where('orders.0.number', $newer->number)
                ->where('orders.1.number', $older->number)
                ->where('orders.0.itemCount', 1)
                // Formatted server-side, like every other figure here.
                ->has('orders.0.total.formatted')
                ->has('orders.0.placedOn'),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Refusing */
    /* ---------------------------------------------------------------- */

    public function test_a_miss_says_nothing_about_which_half_was_wrong(): void
    {
        $order = $this->order('01012345678');

        // Right order number, wrong phone.
        $this->post('/orders/track', [
            'phone' => '01112223334',
            'number' => $order->number,
        ])->assertSessionHasErrors('phone');

        // Right phone, an order number that is not theirs.
        $this->post('/orders/track', [
            'phone' => '01012345678',
            'number' => 'QD-99999',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(
            __('orders.track.not_found'),
            session('errors')->first('phone'),
        );
    }

    public function test_a_lookup_does_not_open_somebody_elses_order(): void
    {
        $theirs = $this->order('01012345678');
        $mine = $this->order('01112223334');

        $this->post('/orders/track', ['phone' => '01112223334'])
            ->assertRedirect('/orders/'.$mine->number);

        // The session proves one order, not every order it has seen.
        $this->get('/orders/'.$theirs->number)->assertNotFound();
    }

    /** A landline cannot have ordered anything — the courier must be able to call. */
    public function test_an_impossible_number_is_rejected_before_any_query(): void
    {
        $this->post('/orders/track', ['phone' => '0221234567'])
            ->assertSessionHasErrors('phone');
    }

    /** A buyer who ordered on a Sudanese number finds the order on it. */
    public function test_a_foreign_number_finds_its_own_order(): void
    {
        $order = $this->order('+249912345678');

        $this->post('/orders/track', ['phone' => '+249 91 234 5678'])
            ->assertRedirect('/orders/'.$order->number);
    }

    /**
     * One phone number cannot be ground down from a rented address list.
     *
     * The route is throttled per IP, which stops one browser working
     * through numbers; this is the opposite shape, and since the phone is
     * the whole credential it is the one worth paying a counter for.
     */
    public function test_attempts_are_counted_against_the_phone_number(): void
    {
        $this->order('01012345678');

        for ($attempt = 0; $attempt < 12; $attempt++) {
            RateLimiter::hit('order-lookup:01012345678', 3600);
        }

        $this->post('/orders/track', ['phone' => '01012345678'])
            ->assertSessionHasErrors('phone');

        // Not found — refused. A successful lookup would have redirected.
        $this->assertStringContainsString(
            '60',
            session('errors')->first('phone'),
        );
    }
}
