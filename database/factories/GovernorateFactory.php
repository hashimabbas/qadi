<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Governorate> */
class GovernorateFactory extends Factory
{
    protected $model = Governorate::class;

    public function definition(): array
    {
        $name = $this->faker->city();

        return [
            'code' => str($name)->slug()->append('-'.fake()->unique()->numberBetween(1, 99999))->value(),
            'name' => ['en' => $name, 'ar' => $name],
            'shipping_fee' => fake()->numberBetween(50, 120),
            'delivery_days_min' => 2,
            'delivery_days_max' => 5,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
