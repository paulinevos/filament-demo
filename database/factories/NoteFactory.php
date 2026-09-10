<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Keeper;
use App\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'noteable_type' => (new Animal)->getMorphClass(),
            'noteable_id' => Animal::factory(),
            'body' => fake()->sentence(),
            'is_pinned' => fake()->boolean(20),
        ];
    }

    /**
     * Attach the note to an enclosure instead of an animal.
     */
    public function forEnclosure(): static
    {
        return $this->state(fn (array $attributes) => [
            'noteable_type' => (new Enclosure)->getMorphClass(),
            'noteable_id' => Enclosure::factory(),
        ]);
    }

    /**
     * Attach the note to a keeper instead of an animal.
     */
    public function forKeeper(): static
    {
        return $this->state(fn (array $attributes) => [
            'noteable_type' => (new Keeper)->getMorphClass(),
            'noteable_id' => Keeper::factory(),
        ]);
    }
}
