<?php

namespace Database\Factories;

use App\Enums\TicketCategory;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketType>
 */
class TicketTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = implode(' ', (array) fake()->unique()->words(2));

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'category' => fake()->randomElement(TicketCategory::cases()),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 10, 200),
            'validity_days' => fake()->randomElement([1, 7, 30, 90, 365]),
            'is_active' => fake()->boolean(80),
            'sort_order' => 0,
        ];
    }
}
