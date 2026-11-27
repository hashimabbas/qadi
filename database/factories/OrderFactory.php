<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Governorate;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1200, 9000);
        $shipping = fake()->randomElement([50, 70, 90, 120]);

        return [
            'number' => 'QD-'.fake()->unique()->numberBetween(10001, 99999),
            'token' => Order::freshToken(),
            'customer_name' => fake()->name(),
            'customer_phone' => '010'.fake()->numerify('########'),
            'customer_email' => null,
            'locale' => 'ar',
            'governorate_id' => Governorate::factory(),
            'city' => fake()->city(),
            'street' => fake()->streetAddress(),
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Pending,
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping,
            'total' => $subtotal + $shipping,
            'placed_at' => now(),
        ];
    }

    /** A transfer still waiting for someone to look at it. */
    public function awaitingReview(): static
    {
        return $this->state(fn () => [
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_status' => PaymentStatus::AwaitingReview,
            'payment_due_at' => now()->addDay(),
        ]);
    }

    /** A transfer whose window has already run out. */
    public function expired(): static
    {
        return $this->state(fn () => [
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_status' => PaymentStatus::AwaitingReview,
            'payment_due_at' => now()->subHour(),
        ]);
    }
}
