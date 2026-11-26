<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Occasion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Occasion> */
class OccasionFactory extends Factory
{
    protected $model = Occasion::class;

    public function definition(): array
    {
        $name = fake()->randomElement([
            'Daily', 'Evening', 'Special Occasions', 'Office', 'Summer',
        ]);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'name' => ['en' => $name, 'ar' => $name],
            'sort_order' => 0,
        ];
    }
}
