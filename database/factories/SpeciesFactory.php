<?php

namespace Database\Factories;

use App\Enums\ConservationStatus;
use App\Enums\Diet;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Species>
 */
class SpeciesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Str::title(implode(' ', (array) fake()->unique()->words(2))),
            'scientific_name' => Str::lower(implode(' ', (array) fake()->unique()->words(2))),
            'family' => fake()->randomElement(['Felidae', 'Canidae', 'Ursidae', 'Lemuridae', 'Equidae', 'Varanidae', 'Psittacidae', 'Herpestidae']),
            'conservation_status' => fake()->randomElement(ConservationStatus::cases()),
            'diet' => fake()->randomElement(Diet::cases()),
            'average_lifespan_years' => fake()->numberBetween(5, 70),
        ];
    }
}
