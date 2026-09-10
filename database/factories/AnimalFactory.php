<?php

namespace Database\Factories;

use App\Enums\AnimalSex;
use App\Enums\HealthStatus;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Animal>
 */
class AnimalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'species_id' => Species::factory(),
            'enclosure_id' => Enclosure::factory(),
            'birth_date' => fake()->dateTimeBetween('-30 years', '-1 year'),
            'sex' => fake()->randomElement(AnimalSex::cases()),
            'weight_kg' => fake()->randomFloat(2, 1, 500),
            'health_status' => HealthStatus::Healthy,
            'special_needs' => null,
            'is_hand_reared' => fake()->boolean(10),
            'traits' => [
                'colour' => fake()->safeColorName(),
                'temperament' => fake()->randomElement(['calm', 'playful', 'shy', 'bold']),
            ],
            'tags' => fake()->randomElements(['crowd-favourite', 'breeding-programme', 'rescue', 'senior', 'juvenile'], 2),
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the animal is being monitored by the veterinary team.
     */
    public function underObservation(): static
    {
        return $this->state(fn (array $attributes) => [
            'health_status' => HealthStatus::UnderObservation,
        ]);
    }

    /**
     * Indicate that the animal is currently receiving treatment.
     */
    public function inTreatment(): static
    {
        return $this->state(fn (array $attributes) => [
            'health_status' => HealthStatus::InTreatment,
        ]);
    }
}
