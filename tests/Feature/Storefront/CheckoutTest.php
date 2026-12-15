<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Checkout, and the record it produces.
 *
 * The order is the only thing in this project that must never change
 * afterwards, so most of what is asserted here is that it kept its own
 * copy of something rather than pointing at the catalogue.
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function variant(float $price = 2000, int $stock = 5, ?float $boxPrice = null): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => $price,
            'box_price' => $boxPrice,
            'stock_quantity' => $stock,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    private function governorate(float $fee = 70): Governorate
    {
        return Governorate::factory()->create([
            'code' => 'cairo',
            'shipping_fee' => $fee,
            'is_active' => true,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function details(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Hasan Ali',
            'customer_phone' => '01012345678',
            'governorate' => 'cairo',
            'city' => 'Nasr City',
            'street' => '14 El Nasr Street',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'accept_terms' => true,
        ], $overrides);
    }

    /* ---------------------------------------------------------------- */
    /* Placing */
    /* ---------------------------------------------------------------- */

    public function test_a_guest_can_place_a_cash_on_delivery_order(): void
    {
        $variant = $this->variant(price: 2000, stock: 5);
        $this->governorate(fee: 70);

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);
        $this->post('/checkout', $this->details())->assertRedirect();

        $order = Order::query()->with('items')->firstOrFail();

        $this->assertSame('QD-10001', $order->number);
        $this->assertNull($order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame('4000.00', $order->subtotal);
        $this->assertSame('70.00', $order->shipping_fee);
        $this->assertSame('4070.00', $order->total);

        // Cash holds nothing open, so it has no clock on it.
        $this->assertNull($order->payment_due_at);

        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->quantity);
        $this->assertSame('2000.00', $order->items->first()->unit_price);

        // The bag is spent.
        $this->get('/cart')->assertInertia(
            fn (AssertableInertia $page) => $page->where('cart.isEmpty', true),
        );
    }

    public function test_placing_an_order_takes_the_stock_off_the_shelf(): void
    {
        $variant = $this->variant(stock: 5);
        $this->governorate();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 3]);
        $this->post('/checkout', $this->details());

        $this->assertSame(2, $variant->fresh()->stock_quantity);
    }

    /**
     * The cart's `reconcile()` is advisory and does not lock. Stock can
     * fall between the bag being filled and the form being posted, and
     * the order is the last place that can refuse.
     */
    public function test_an_order_is_refused_when_the_stock_went_while_the_form_was_open(): void
    {
        $variant = $this->variant(stock: 5);
        $this->governorate();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 3]);

        // Sold to somebody else in the meantime.
        $variant->update(['stock_quantity' => 1]);

        $this->post('/checkout', $this->details())->assertRedirect();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, $variant->fresh()->stock_quantity);
    }

    public function test_the_order_freezes_the_name_and_the_price_it_was_bought_at(): void
    {
        $variant = $this->variant(price: 2000);
        $variant->product->setTranslation('name', 'en', 'Oud Royale')->save();
        $this->governorate();

        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details());

        // The catalogue moves on; the record does not.
        $variant->product->setTranslation('name', 'en', 'Oud Royale Reserve')->save();
        $variant->update(['price' => 2600]);

        $item = Order::query()->firstOrFail()->items->first();

        // Both locales are frozen, not only the one being read.
        $this->assertSame('Oud Royale', $item->getTranslation('product_name', 'en'));
        $this->assertSame('2000.00', $item->unit_price);
        $this->assertSame('2000.00', Order::query()->firstOrFail()->subtotal);
    }

    public function test_a_boxed_line_is_ordered_at_the_boxed_price(): void
    {
        $variant = $this->variant(price: 2000, boxPrice: 2400);
        $this->governorate();

        $this->post('/cart', ['variant' => $variant->id, 'with_box' => true]);
        $this->post('/checkout', $this->details());

        $item = Order::query()->firstOrFail()->items->first();

        $this->assertTrue($item->with_box);
        $this->assertSame('2400.00', $item->unit_price);
    }

    /* ---------------------------------------------------------------- */
    /* What the buyer must give */
    /* ---------------------------------------------------------------- */

    public function test_a_phone_number_is_required_and_an_email_is_not(): void
    {
        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);

        $this->post('/checkout', $this->details(['customer_phone' => '']))
            ->assertSessionHasErrors('customer_phone');

        $this->assertSame(0, Order::query()->count());

        $this->post('/checkout', $this->details())->assertRedirect();

        $this->assertNull(Order::query()->firstOrFail()->customer_email);
    }

    /**
     * The house is Sudanese and so are many of its buyers. A number the
     * courier can ring is the requirement; an Egyptian number is not.
     */
    public function test_a_foreign_number_with_its_country_code_is_accepted(): void
    {
        $variant = $this->variant(stock: 9);
        $this->governorate();

        foreach (['+249 91 234 5678', '00249912345678'] as $phone) {
            $this->post('/cart', ['variant' => $variant->id]);
            $this->post('/checkout', $this->details(['customer_phone' => $phone]))
                ->assertRedirect();
        }

        $this->assertSame(
            ['+249912345678'],
            Order::query()->pluck('customer_phone')->unique()->values()->all(),
        );
    }

    /**
     * What is refused is a number nobody could dial, not a number from
     * somewhere else. `0912345678` is a Sudanese mobile and an Egyptian
     * typo in the same digits, and with no country code in front of it
     * the shop would be guessing which.
     */
    public function test_a_number_that_cannot_be_dialled_is_refused(): void
    {
        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);

        foreach (['0223456789', '0912345678', '0191234567', '12345'] as $phone) {
            $this->post('/checkout', $this->details(['customer_phone' => $phone]))
                ->assertSessionHasErrors('customer_phone');
        }
    }

    /**
     * The same customer typing their number three ways must not become
     * three customers to a search box.
     */
    public function test_a_phone_number_is_stored_in_one_shape(): void
    {
        $variant = $this->variant(stock: 9);
        $this->governorate();

        foreach (['+20 101 234 5678', '00201012345678', '01012345678'] as $phone) {
            $this->post('/cart', ['variant' => $variant->id]);
            $this->post('/checkout', $this->details(['customer_phone' => $phone]))
                ->assertRedirect();
        }

        $this->assertSame(
            ['01012345678'],
            Order::query()->pluck('customer_phone')->unique()->values()->all(),
        );
    }

    public function test_the_order_cannot_be_placed_without_accepting_how_the_details_are_used(): void
    {
        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);

        $this->post('/checkout', $this->details(['accept_terms' => false]))
            ->assertSessionHasErrors('accept_terms');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_sends_an_empty_bag_back_to_the_cart(): void
    {
        $this->governorate();

        $this->get('/checkout')->assertRedirect('/cart');
    }

    /* ---------------------------------------------------------------- */
    /* The confirmation page */
    /* ---------------------------------------------------------------- */

    public function test_the_confirmation_page_stands_alone_without_an_email(): void
    {
        Mail::fake();

        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details());

        $order = Order::query()->firstOrFail();

        $this->get("/orders/{$order->number}?t={$order->token}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('orders/show')
                ->where('order.number', $order->number)
                ->where('order.totals.total.amount', $order->total)
                ->where('order.customer.phone', '01012345678')
                ->has('order.items', 1),
        );

        Mail::assertNothingQueued();
    }

    public function test_an_email_is_sent_only_when_one_was_given(): void
    {
        Mail::fake();

        $variant = $this->variant(stock: 4);
        $this->governorate();

        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details(['customer_email' => 'buyer@example.com']));

        Mail::assertQueued(OrderPlaced::class, fn (OrderPlaced $mail) => $mail->hasTo('buyer@example.com'));
    }

    /**
     * Order numbers are sequential and so are guessable. Someone else's
     * order is a 404, not a 403 — confirming that QD-10002 exists is
     * itself an answer.
     */
    public function test_a_strangers_order_is_not_readable(): void
    {
        $order = Order::factory()->create();

        $this->get("/orders/{$order->number}")->assertNotFound();
        $this->get("/orders/{$order->number}?t=".Order::freshToken())->assertNotFound();
        $this->get("/orders/{$order->number}?t={$order->token}")->assertOk();
    }

    public function test_the_session_that_placed_an_order_can_read_it_without_the_token(): void
    {
        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details());

        $order = Order::query()->firstOrFail();

        $this->get("/orders/{$order->number}")->assertOk();
    }

    /* ---------------------------------------------------------------- */
    /* Bank transfer */
    /* ---------------------------------------------------------------- */

    private function withBankDetails(): void
    {
        Settings::put([
            'whatsapp_number' => '+20 100 000 0000',
            'bank_name' => 'Test Bank',
            'bank_account_name' => 'QADI',
            'bank_account_number' => '1234567890',
        ]);
    }

    public function test_a_transfer_order_waits_and_carries_a_prefilled_whatsapp_link(): void
    {
        $this->withBankDetails();

        $variant = $this->variant(price: 2000);
        $this->governorate(fee: 70);
        $this->post('/cart', ['variant' => $variant->id]);

        $this->post('/checkout', $this->details([
            'payment_method' => PaymentMethod::BankTransfer->value,
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertNotNull($order->payment_due_at);

        $page = $this->get("/orders/{$order->number}?t={$order->token}");

        $page->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('order.transfer.bank.accountNumber', '1234567890')
                // Digits only: WhatsApp takes no plus sign and no spaces.
                // The long `api.whatsapp.com` host, not `wa.me`, which a
                // filtered connection does not resolve — see TRAPS.
                ->where('order.transfer.whatsappUrl', fn (string $url) => str_starts_with($url, 'https://api.whatsapp.com/send?phone=201000000000&text=')),
        );

        // The order number has to survive into the message — it is the
        // only thing tying a WhatsApp chat back to this row.
        $props = $page->viewData('page')['props'];
        $this->assertStringContainsString($order->number, $props['order']['transfer']['message']);
    }

    public function test_bank_transfer_is_not_offered_until_the_bank_details_exist(): void
    {
        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);

        $this->get('/checkout')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('paymentMethods', 1)
                ->where('paymentMethods.0.value', PaymentMethod::CashOnDelivery->value),
        );
    }

    /**
     * Saying "I have transferred" is a claim, not a payment. It may move
     * an order no further than a human's in-tray.
     */
    public function test_telling_the_shop_a_transfer_was_sent_only_asks_for_a_review(): void
    {
        $this->withBankDetails();

        $variant = $this->variant();
        $this->governorate();
        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details([
            'payment_method' => PaymentMethod::BankTransfer->value,
        ]));

        $order = Order::query()->firstOrFail();

        $this->post("/orders/{$order->number}/transfer?t={$order->token}", [
            'reference' => 'TRX-9931',
        ])->assertRedirect();

        $order->refresh();

        $this->assertSame(PaymentStatus::AwaitingReview, $order->payment_status);
        $this->assertSame('TRX-9931', $order->payment_reference);
        $this->assertSame(OrderStatus::Pending, $order->status);
    }

    public function test_a_signed_in_customer_owns_their_order(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant();
        $this->governorate();

        $this->actingAs($user);
        $this->post('/cart', ['variant' => $variant->id]);
        $this->post('/checkout', $this->details());

        $order = Order::query()->firstOrFail();

        $this->assertSame($user->id, $order->user_id);
        $this->get("/orders/{$order->number}")->assertOk();
    }
}
