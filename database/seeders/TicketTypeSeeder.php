<?php

namespace Database\Seeders;

use App\Enums\TicketCategory;
use App\Models\TicketType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->roster() as $position => $attributes) {
            TicketType::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                [...$attributes, 'sort_order' => $position + 1],
            );
        }
    }

    /**
     * Curated catalogue of tickets. Twilight Pass is kept inactive so there is
     * a retired ticket type to filter on.
     *
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            ['name' => 'Day Pass', 'slug' => 'day-pass', 'category' => TicketCategory::DayVisit, 'description' => 'General admission for a full day.', 'price' => 32.50, 'validity_days' => 1, 'is_active' => true],
            ['name' => 'Student Day Pass', 'slug' => 'student-day-pass', 'category' => TicketCategory::Student, 'description' => 'Discounted admission with a current student ID.', 'price' => 22.00, 'validity_days' => 1, 'is_active' => true],
            ['name' => 'Family Day Pass', 'slug' => 'family-day-pass', 'category' => TicketCategory::Family, 'description' => 'Admission for two adults and up to three children.', 'price' => 84.00, 'validity_days' => 1, 'is_active' => true],
            ['name' => 'Season Pass', 'slug' => 'season-pass', 'category' => TicketCategory::Season, 'description' => 'Unlimited admission for twelve months.', 'price' => 140.00, 'validity_days' => 365, 'is_active' => true],
            ['name' => 'VIP Tour Experience', 'slug' => 'vip-tour-experience', 'category' => TicketCategory::Experience, 'description' => 'Guided behind-the-scenes tour with one of our keepers.', 'price' => 75.00, 'validity_days' => 1, 'is_active' => true],
            ['name' => 'Twilight Pass', 'slug' => 'twilight-pass', 'category' => TicketCategory::DayVisit, 'description' => 'Admission from 4pm to closing. Retired for the season.', 'price' => 19.00, 'validity_days' => 1, 'is_active' => false],
        ];
    }
}
