<?php

namespace Database\Seeders;

use App\Models\TicketSale;
use App\Models\TicketType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketSaleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->curated() as $row) {
            TicketSale::query()->create($this->attributesFor($row));
        }

        $this->generateAdditionalSales();
    }

    /**
     * Hand-picked sales that pin down each ticket type in the data, including
     * one refunded season pass and a null visit date.
     *
     * @return array<int, array<string, mixed>>
     */
    private function curated(): array
    {
        return [
            ['type' => 'season-pass', 'customer_name' => 'Maya Wilson', 'customer_email' => 'maya.wilson@example.com', 'visit_date' => null, 'quantity' => 1, 'is_refunded' => false, 'created_at' => '2026-08-29 10:12:00'],
            ['type' => 'day-pass', 'customer_name' => 'Omar Farouk', 'customer_email' => null, 'visit_date' => '2026-09-07', 'quantity' => 2, 'is_refunded' => false, 'created_at' => '2026-09-06 08:40:00'],
            ['type' => 'student-day-pass', 'customer_name' => 'Sarah Kim', 'customer_email' => 'sarah.kim@example.com', 'visit_date' => '2026-09-07', 'quantity' => 1, 'is_refunded' => false, 'created_at' => '2026-09-05 19:03:00'],
            ['type' => 'family-day-pass', 'customer_name' => 'Leo Marsh', 'customer_email' => 'leo.marsh@example.com', 'visit_date' => '2026-09-08', 'quantity' => 1, 'is_refunded' => false, 'created_at' => '2026-09-02 14:22:00'],
            ['type' => 'season-pass', 'customer_name' => 'Ingrid Havel', 'customer_email' => 'ingrid.havel@example.com', 'visit_date' => null, 'quantity' => 1, 'is_refunded' => true, 'created_at' => '2026-07-18 11:05:00'],
            ['type' => 'student-day-pass', 'customer_name' => 'Tomás Ruiz', 'customer_email' => null, 'visit_date' => '2026-09-05', 'quantity' => 1, 'is_refunded' => false, 'created_at' => '2026-09-05 09:17:00'],
            ['type' => 'vip-tour-experience', 'customer_name' => 'Priya Nair', 'customer_email' => 'priya.nair@example.com', 'visit_date' => '2026-09-12', 'quantity' => 2, 'is_refunded' => false, 'created_at' => '2026-09-01 16:41:00'],
            ['type' => 'day-pass', 'customer_name' => 'Felix Braun', 'customer_email' => 'felix.braun@example.com', 'visit_date' => '2026-09-06', 'quantity' => 3, 'is_refunded' => false, 'created_at' => '2026-09-03 12:33:00'],
        ];
    }

    /**
     * Bulk sales keep the playground data alive; the seed makes the generator's
     * output stable so re-running the seeder yields the same spread.
     */
    private function generateAdditionalSales(): void
    {
        $ticketSlugs = ['day-pass', 'student-day-pass', 'season-pass', 'family-day-pass'];
        $typeIds = TicketType::query()->whereIn('slug', $ticketSlugs)->pluck('id');

        fake()->seed(90210);

        for ($i = 0; $i < 22; $i++) {
            TicketSale::query()->create([
                'ticket_type_id' => $typeIds->random(),
                'customer_name' => fake()->name(),
                'customer_email' => fake()->optional(80)->safeEmail(),
                'visit_date' => fake()->optional(85)->dateTimeBetween('-1 day', '+21 days'),
                'quantity' => fake()->numberBetween(1, 5),
                'is_refunded' => fake()->boolean(8),
                'created_at' => fake()->dateTimeBetween('-45 days', 'now'),
            ]);
        }
    }

    /**
     * Map a curated sales row to the attributes ready for insertion.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributesFor(array $row): array
    {
        return [
            'ticket_type_id' => TicketType::query()->where('slug', $row['type'])->valueOrFail('id'),
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'visit_date' => $row['visit_date'],
            'quantity' => $row['quantity'],
            'is_refunded' => $row['is_refunded'],
            'created_at' => $row['created_at'],
        ];
    }
}
