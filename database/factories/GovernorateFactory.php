<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ShippingCountry;
use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Governorate> */
class GovernorateFactory extends Factory
{
    protected $model = Governorate::class;

    /** A whole country at one flat rate, the way Sudan is modelled. */
    public function country(ShippingCountry $country = ShippingCountry::Sudan): static
    {
        return $this->state(fn (): array => [
            'country' => $country,
            'delivery_days_min' => 7,
            'delivery_days_max' => 14,
            'sort_order' => 100,
        ]);
    }

    public function definition(): array
    {
        $name = $this->faker->city();

        return [
            'code' => str($name)->slug()->append('-'.fake()->unique()->numberBetween(1, 99999))->value(),
            'name' => ['en' => $name, 'ar' => $name],
            'country' => ShippingCountry::Egypt,
            'shipping_fee' => fake()->numberBetween(50, 120),
            'delivery_days_min' => 2,
            'delivery_days_max' => 5,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
