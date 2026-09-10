<?php

namespace Database\Factories;

use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Zone>
 */
class ZoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->streetName().' Trail';

        return [
            'name' => $name,
            'code' => Str::upper(Str::slug($name, '')),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
