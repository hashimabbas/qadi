<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContactMessage> */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            // A real Egyptian mobile shape, since the column is only ever
            // written through the rule that produces this shape.
            'phone' => '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->numerify('########'),
            'email' => fake()->boolean(70) ? fake()->safeEmail() : null,
            'topic' => fake()->randomElement(ContactTopic::cases()),
            'message' => fake()->paragraph(),
            'locale' => fake()->randomElement(['ar', 'en']),
            'handled_at' => null,
            'handled_by' => null,
            'staff_note' => null,
        ];
    }

    /** Already dealt with, so a test can tell the two queues apart. */
    public function handled(): static
    {
        return $this->state(fn (): array => [
            'handled_at' => now()->subHour(),
            'staff_note' => 'Rang them back.',
        ]);
    }

    public function topic(ContactTopic $topic): static
    {
        return $this->state(fn (): array => ['topic' => $topic]);
    }
}
