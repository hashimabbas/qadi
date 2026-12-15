<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\ShippingCountry;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\GovernorateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Delivery outside Egypt: one row for a whole country.
 *
 * The client sells to Sudan at a flat rate and does not want its states
 * listed, so a destination is either an Egyptian governorate or an entire
 * country. The two live in one table and are told apart by `country`,
 * which is also what the checkout select groups by — ungrouped, Sudan read
 * as a governorate of Egypt. `DECISIONS.md` 31.
 */
class ShippingDestinationTest extends TestCase
{
    use RefreshDatabase;

    private function variant(float $price = 2000): ProductVariant
    {
        return ProductVariant::factory()
            ->for(Product::factory())
            ->create([
                'size_ml' => 50,
                'price' => $price,
                'stock_quantity' => 5,
                'is_default' => true,
                'is_active' => true,
            ]);
    }

    private function sudan(float $fee = 500, bool $listed = true): Governorate
    {
        return Governorate::factory()->country()->create([
            'code' => 'sudan',
            'name' => ['en' => 'Sudan', 'ar' => 'السودان'],
            'shipping_fee' => $fee,
            'is_active' => $listed,
        ]);
    }

    /* ---------------------------------------------------------------- */
    /* What the seeder puts there */
    /* ---------------------------------------------------------------- */

    /** One row for the country, not a row per state — the client's call. */
    public function test_sudan_is_seeded_as_a_single_destination(): void
    {
        $this->seed(GovernorateSeeder::class);

        $outside = Governorate::query()
            ->where('country', '!=', ShippingCountry::Egypt->value)
            ->get();

        $this->assertCount(1, $outside);
        $this->assertSame('sudan', $outside->first()?->code);
        $this->assertSame(ShippingCountry::Sudan, $outside->first()?->country);
    }

    /**
     * An order the shop cannot cost is worse than an order it cannot take.
     *
     * The client had not been quoted a rate to Sudan when this was built,
     * so the row ships switched off and one toggle in the admin lists it.
     * This test fails the day somebody prices it, which is the day to
     * delete the test rather than the day to wonder why checkout is wrong.
     */
    public function test_sudan_is_not_offered_until_its_rate_is_quoted(): void
    {
        $this->seed(GovernorateSeeder::class);

        $sudan = Governorate::query()->where('code', 'sudan')->sole();

        $this->assertFalse($sudan->is_active);
        $this->assertSame('0.00', $sudan->shipping_fee);
        $this->assertNotContains('sudan', Governorate::query()->active()->pluck('code')->all());
    }

    /* ---------------------------------------------------------------- */
    /* What the customer is offered */
    /* ---------------------------------------------------------------- */

    /** Egypt first, whatever order the rows were created in. */
    public function test_the_select_lists_egypt_before_anywhere_else(): void
    {
        $this->sudan();
        Governorate::factory()->create(['code' => 'cairo', 'sort_order' => 0]);

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('destinations', 2)
                ->where('destinations.0.code', 'cairo')
                ->where('destinations.1.code', 'sudan'),
        );
    }

    /**
     * The country travels with the option, named in the page's language.
     *
     * The select groups on it, and a group with no label is a group the
     * customer cannot read.
     */
    public function test_an_option_carries_its_country_in_both_languages(): void
    {
        $this->sudan();

        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('destinations.0.country', 'SD')
                ->where('destinations.0.countryName', 'Sudan'),
        );

        $this->get('/ar/cart')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('destinations.0.countryName', 'السودان'),
        );
    }

    /* ---------------------------------------------------------------- */
    /* What it costs */
    /* ---------------------------------------------------------------- */

    /** The flat rate is charged like any other, and frozen onto the order. */
    public function test_an_order_to_sudan_is_charged_the_country_rate(): void
    {
        $sudan = $this->sudan(fee: 500);
        $variant = $this->variant(price: 2000);

        $this->post('/cart', ['variant' => $variant->id]);

        $this->post('/checkout', [
            'customer_name' => 'Omer Ali',
            'customer_phone' => '+249912345678',
            'governorate' => $sudan->code,
            'city' => 'Khartoum',
            'street' => 'Street 41, Amarat',
            'payment_method' => 'cash_on_delivery',
            'accept_terms' => true,
        ])->assertRedirect();

        $order = Order::query()->sole();

        $this->assertSame('500.00', $order->shipping_fee);
        $this->assertSame('2500.00', $order->total);
        $this->assertSame($sudan->getKey(), $order->governorate_id);
    }

    /**
     * Cash on delivery stays on the list for Sudan — the client was asked
     * directly on 2026-12-15 and said both methods apply everywhere. It is
     * their call to make and not the courier's, so nothing here filters the
     * payment methods by destination.
     */
    public function test_cash_on_delivery_is_offered_for_a_destination_outside_egypt(): void
    {
        $this->sudan();
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        $this->get('/checkout')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('paymentMethods.0.value', 'cash_on_delivery'),
        );
    }

    /** Switched off, it is gone from the list and refused by the server. */
    public function test_an_unlisted_country_cannot_be_chosen(): void
    {
        $sudan = $this->sudan(listed: false);
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        $this->put('/cart/governorate', ['governorate' => $sudan->code])
            ->assertSessionHasErrors('governorate');
    }
}
