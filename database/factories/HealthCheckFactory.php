<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\HealthCheck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthCheck>
 */
class HealthCheckFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'animal_id' => Animal::factory(),
            'checked_at' => fake()->dateTimeBetween('-2 years'),
            'weight_kg' => fake()->randomFloat(2, 1, 500),
            'temperature_c' => fake()->randomFloat(1, 35, 40),
            'notes' => fake()->optional()->sentence(),
            'sort' => 0,
        ];
    }
}
