<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\FragranceFamily;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word().' '.fake()->word());

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'name' => ['en' => $name, 'ar' => $name],
            'tagline' => ['en' => fake()->sentence(4), 'ar' => fake()->sentence(4)],
            'description' => ['en' => fake()->paragraph(), 'ar' => fake()->paragraph()],
            'story' => null,
            'fragrance_family_id' => FragranceFamily::factory(),
            'gender' => fake()->randomElement(Gender::cases()),
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 0,
            'published_at' => now(),
        ];
    }

    /** Hidden from the storefront. */
    public function draft(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'published_at' => null,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    /**
     * A saleable fragrance: one default bottle size with stock.
     *
     * The admin form requires at least one size before a product can be
     * saved, and `Product::scopePublished()` hides products that have
     * none — so most tests want this rather than a bare product.
     */
    public function withVariant(int $sizeMl = 50, float $price = 1500): static
    {
        return $this->afterCreating(function (Product $product) use ($sizeMl, $price): void {
            $product->variants()->create([
                'sku' => 'QD-'.strtoupper(fake()->unique()->bothify('??##')),
                'size_ml' => $sizeMl,
                'price' => $price,
                'stock_quantity' => 25,
                'is_default' => true,
                'is_active' => true,
            ]);
        });
    }
}
