<?php

namespace Database\Factories;

use App\Models\TicketSale;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketSale>
 */
class TicketSaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_type_id' => TicketType::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->optional()->safeEmail(),
            'visit_date' => fake()->optional()->dateTimeBetween('today', '+21 days'),
            'quantity' => fake()->numberBetween(1, 6),
            'is_refunded' => fake()->boolean(10),
        ];
    }
}
