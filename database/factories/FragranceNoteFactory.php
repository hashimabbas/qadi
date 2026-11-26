<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FragranceNote;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FragranceNote> */
class FragranceNoteFactory extends Factory
{
    protected $model = FragranceNote::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word().' '.fake()->word());

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'name' => ['en' => $name, 'ar' => $name],
        ];
    }
}
