<?php

namespace Database\Factories;

use App\Enums\HabitatType;
use App\Models\Enclosure;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enclosure>
 */
class EnclosureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'zone_id' => Zone::factory(),
            'name' => fake()->unique()->colorName().' '.fake()->randomElement(['Plain', 'Grove', 'Cove', 'Ridge', 'Paddock', 'Terrarium', 'Isle']),
            'habitat_type' => fake()->randomElement(HabitatType::cases()),
            'size_sqm' => fake()->numberBetween(50, 2000),
            'max_capacity' => fake()->numberBetween(2, 40),
            'is_open' => fake()->boolean(80),
        ];
    }
}
