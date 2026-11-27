<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        $size = fake()->randomElement([30, 50, 100]);

        return [
            'product_id' => Product::factory(),
            'sku' => 'QD-'.fake()->unique()->bothify('??##-###'),
            'size_ml' => $size,
            'price' => fake()->numberBetween(800, 6000),
            'stock_quantity' => fake()->numberBetween(0, 50),
            'is_default' => false,
            'is_active' => true,
        ];
    }

    /**
     * Gives the size a gift box, priced above the bare bottle.
     *
     * Derived in afterMaking for the same reason as `onSale()`: a state
     * closure runs before any price handed to create(), so it would base
     * the box on the factory's random price, not the stored one.
     */
    public function withBox(float $multiplier = 1.15): static
    {
        return $this->afterMaking(function (ProductVariant $variant) use ($multiplier): void {
            $variant->box_price = round((float) $variant->price * $multiplier, 2);
        });
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'stock_quantity' => 0,
            'allow_backorder' => false,
        ]);
    }

    /**
     * Marks the variant as discounted.
     *
     * The "was" price is derived in afterMaking, not in a state closure:
     * state closures run before any price passed to create(), so deriving
     * it there would base the discount on the factory's random price and
     * contradict the price actually stored.
     */
    public function onSale(float $multiplier = 1.25): static
    {
        return $this->afterMaking(function (ProductVariant $variant) use ($multiplier): void {
            $variant->compare_at_price = round((float) $variant->price * $multiplier, 2);
        });
    }
}
