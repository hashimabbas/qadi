<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FragranceFamily;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FragranceFamily> */
class FragranceFamilyFactory extends Factory
{
    protected $model = FragranceFamily::class;

    public function definition(): array
    {
        $name = fake()->randomElement([
            'Oriental', 'Woody', 'Floral', 'Citrus', 'Amber', 'Aquatic',
        ]);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'name' => ['en' => $name, 'ar' => $name],
            'description' => null,
            'sort_order' => 0,
        ];
    }
}
