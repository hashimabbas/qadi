<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\NeedsAttention;
use App\Filament\Widgets\ShopPulse;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The admin dashboard, which was four empty rectangles until now.
 *
 * These render the widgets rather than inspect their classes: a stat that
 * divides by zero or reads a column that does not exist throws in the
 * Livewire render and nowhere else, and that is precisely the failure an
 * empty dev database hides.
 */
class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $staff = User::factory()->create(['email_verified_at' => now()]);
        $staff->assignRole('admin');

        $this->actingAs($staff);
    }

    /* ---------------------------------------------------------------- */
    /* The queue */
    /* ---------------------------------------------------------------- */

    public function test_the_queue_renders_on_an_empty_shop(): void
    {
        // The state every new install starts in, and the one most likely to
        // divide by zero or render a null.
        Livewire::test(NeedsAttention::class)
            ->assertOk()
            ->assertSee('Transfers to review')
            ->assertSee('Nothing waiting')
            ->assertSee('The inbox is clear');
    }

    public function test_the_queue_counts_transfers_waiting_for_a_person(): void
    {
        Order::factory()->count(3)->awaitingReview()->create();
        Order::factory()->count(2)->create();

        Livewire::test(NeedsAttention::class)
            ->assertOk()
            ->assertSee('A person must confirm each one');
    }

    public function test_the_queue_counts_unanswered_messages_only(): void
    {
        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->handled()->create();

        Livewire::test(NeedsAttention::class)
            ->assertOk()
            ->assertSee('From the contact page')
            ->assertDontSee('The inbox is clear');
    }

    public function test_the_queue_sees_a_listed_size_with_no_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create([
            'is_active' => true,
            'stock_quantity' => 0,
        ]);

        Livewire::test(NeedsAttention::class)
            ->assertOk()
            ->assertSee('Listed with no stock behind it');
    }

    public function test_a_sold_out_size_that_is_not_listed_is_not_a_problem(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create([
            'is_active' => false,
            'stock_quantity' => 0,
        ]);

        Livewire::test(NeedsAttention::class)
            ->assertOk()
            ->assertSee('Every listed size is in stock');
    }

    /* ---------------------------------------------------------------- */
    /* The pulse */
    /* ---------------------------------------------------------------- */

    public function test_the_pulse_renders_with_no_orders_at_all(): void
    {
        Livewire::test(ShopPulse::class)
            ->assertOk()
            ->assertSee('Orders placed')
            ->assertSee('Nothing in either window')
            // An average of nothing is not zero.
            ->assertSee('No paid order in the window');
    }

    public function test_the_pulse_counts_money_only_once_it_is_real(): void
    {
        Order::factory()->create(['total' => 1000, 'payment_status' => PaymentStatus::Paid]);
        Order::factory()->create(['total' => 9999, 'payment_status' => PaymentStatus::AwaitingReview]);

        $rendered = (string) Livewire::test(ShopPulse::class)->assertOk()->html();

        $this->assertStringContainsString(
            '1,000',
            $rendered,
            'The paid order is missing from "Money in".',
        );
        $this->assertStringNotContainsString(
            '10,999',
            $rendered,
            'An unconfirmed transfer was counted as money in — nothing is paid until a person says so.',
        );
    }

    public function test_growth_from_nothing_is_not_a_percentage(): void
    {
        Order::factory()->count(2)->create();

        Livewire::test(ShopPulse::class)
            ->assertOk()
            ->assertSee('New in this window')
            // Dividing by an empty previous window would print this.
            ->assertDontSee('INF');
    }

    /* ---------------------------------------------------------------- */
    /* Latest orders */
    /* ---------------------------------------------------------------- */

    public function test_the_latest_orders_card_is_honest_when_empty(): void
    {
        Livewire::test(LatestOrders::class)
            ->assertOk()
            ->assertSee('No orders yet');
    }

    public function test_the_latest_orders_card_shows_the_five_newest(): void
    {
        $old = Order::factory()->create([
            'number' => 'QD-00001',
            'placed_at' => now()->subMonth(),
        ]);

        $recent = Order::factory()->count(5)->sequence(
            fn (object $sequence): array => [
                'number' => 'QD-1000'.$sequence->index,
                'placed_at' => now()->subMinutes($sequence->index),
            ],
        )->create();

        $test = Livewire::test(LatestOrders::class)->assertOk();

        foreach ($recent as $order) {
            $test->assertSee($order->number);
        }

        // Six orders, five rows: the oldest has to fall off the bottom.
        $test->assertDontSee($old->number);
    }
}
