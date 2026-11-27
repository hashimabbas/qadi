<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The back office side of an order: reviewing a transfer, moving an
 * order along, and letting an unpaid one expire.
 *
 * The rule under all of it is that the software never decides a payment
 * arrived — a person does, and the order records which person.
 */
class OrderAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->staff = User::factory()->create(['email_verified_at' => now()]);
        $this->staff->assignRole('admin');

        $this->actingAs($this->staff);
    }

    private function orderWithStock(int $stock = 5, int $quantity = 2): Order
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => 2000,
            'stock_quantity' => $stock - $quantity,
            'is_active' => true,
        ]);

        $order = Order::factory()->create([
            'governorate_id' => Governorate::factory(),
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_status' => PaymentStatus::AwaitingReview,
            'payment_due_at' => now()->addDay(),
        ]);

        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => ['en' => 'Oud Royale', 'ar' => 'عود رويال'],
            'sku' => $variant->sku,
            'size_ml' => 50,
            'with_box' => false,
            'quantity' => $quantity,
            'unit_price' => 2000,
            'line_total' => 2000 * $quantity,
        ]);

        return $order->load('items.variant');
    }

    /* ---------------------------------------------------------------- */

    public function test_accepting_a_payment_records_who_decided(): void
    {
        $order = $this->orderWithStock();

        Livewire::test(ViewOrder::class, ['record' => $order->number])
            ->callAction('acceptPayment', ['reference' => 'TRX-5512'])
            ->assertHasNoActionErrors();

        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        // Accepting the money also confirms the order: nothing else
        // would, and a paid order sitting in "pending" reads as unseen.
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame('TRX-5512', $order->payment_reference);
        $this->assertSame($this->staff->id, $order->payment_reviewed_by);
        $this->assertNotNull($order->payment_reviewed_at);
        // Reviewed, so nothing is waiting on a clock any more.
        $this->assertNull($order->payment_due_at);
    }

    public function test_rejecting_a_payment_cancels_the_order_and_returns_the_stock(): void
    {
        $order = $this->orderWithStock(stock: 5, quantity: 2);
        $variant = $order->items->first()->variant;

        $this->assertSame(3, $variant->stock_quantity);

        Livewire::test(ViewOrder::class, ['record' => $order->number])
            ->callAction('rejectPayment', ['note' => 'Nothing arrived in the account.'])
            ->assertHasNoActionErrors();

        $order->refresh();

        $this->assertSame(PaymentStatus::Rejected, $order->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(5, $variant->fresh()->stock_quantity);
    }

    public function test_an_order_moves_one_step_at_a_time(): void
    {
        $order = $this->orderWithStock();

        $this->assertSame(
            ['confirmed', 'cancelled'],
            array_map(fn (OrderStatus $s) => $s->value, $order->status->nextStates()),
        );

        Livewire::test(ViewOrder::class, ['record' => $order->number])
            ->callAction('advance', ['status' => OrderStatus::Confirmed->value]);

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        // Shipped is not reachable from pending, and the service refuses
        // rather than trusting whatever a form posted.
        app(OrderService::class)->advance($order->fresh(), OrderStatus::Delivered);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    /**
     * Cash arrives with the courier. Delivery is the only moment that
     * can mark it paid, and nothing else in the system ever will.
     */
    public function test_delivering_a_cash_order_marks_it_paid(): void
    {
        $order = Order::factory()->create([
            'governorate_id' => Governorate::factory(),
            'status' => OrderStatus::Shipped,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Pending,
        ]);

        app(OrderService::class)->advance($order, OrderStatus::Delivered);

        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_the_queue_opens_on_the_transfers_that_are_waiting(): void
    {
        $this->orderWithStock();

        Livewire::test(ListOrders::class)
            ->assertSet('activeTab', 'awaiting_payment')
            ->assertCanSeeTableRecords(Order::query()->awaitingPayment()->get());
    }

    /* ---------------------------------------------------------------- */

    /**
     * Stock is held from the moment an order is placed, so a transfer
     * that never arrives cannot hold the last bottle for ever.
     */
    public function test_an_unpaid_transfer_expires_and_gives_its_stock_back(): void
    {
        $order = $this->orderWithStock(stock: 5, quantity: 2);
        $order->update(['payment_due_at' => now()->subHour()]);

        $this->artisan('qadi:expire-orders')->assertSuccessful();

        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(5, $order->items->first()->variant->fresh()->stock_quantity);
    }

    public function test_a_transfer_still_inside_its_window_is_left_alone(): void
    {
        $order = $this->orderWithStock();

        $this->artisan('qadi:expire-orders');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_cancelling_twice_does_not_invent_stock(): void
    {
        $order = $this->orderWithStock(stock: 5, quantity: 2);
        $orders = app(OrderService::class);

        $orders->cancel($order);
        $orders->cancel($order->fresh()->load('items.variant'));

        $this->assertSame(5, $order->items->first()->variant->fresh()->stock_quantity);
    }

    /** The client keeps no SKUs, so one is generated — DECISIONS.md 16. */
    public function test_a_variant_saved_without_a_sku_is_given_one(): void
    {
        $product = Product::factory()->create(['slug' => 'oud-royale']);

        $variant = ProductVariant::factory()->for($product)->create([
            'sku' => null,
            'size_ml' => 100,
        ]);

        $this->assertSame('QD-OUD-ROYALE-100', $variant->sku);
    }
}
