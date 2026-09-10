<?php

namespace Database\Factories;

use App\Models\Keeper;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Keeper>
 */
class KeeperFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'title' => fake()->randomElement(['Senior Keeper', 'Veterinary Technician', 'Aquatics Lead', 'Avian Specialist', 'Herptile Keeper', 'Horticulturist']),
            'hired_at' => fake()->dateTimeBetween('-20 years'),
        ];
    }
}
