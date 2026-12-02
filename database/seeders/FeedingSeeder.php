<?php

namespace Database\Seeders;

use App\Enums\Diet;
use App\Enums\HealthStatus;
use App\Models\Animal;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FeedingSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Every animal had a feeding six weeks ago. Healthy animals were fed on
     * each of the last three days, unwell animals only once, at half the
     * portion, so the feeding counts and portions vary between animals and the
     * "this month" constraint has something to leave out.
     */
    public function run(): void
    {
        Animal::query()->with('species')->orderBy('sort_order')->each(function (Animal $animal): void {
            $food = $this->foodFor($animal->species->diet);
            $portion = round((float) $animal->weight_kg * 0.02, 2);

            $animal->feedings()->create(['fed_at' => now()->subWeeks(6)->toDateString(), 'food' => $food, 'portion_kg' => $portion]);

            if ($animal->health_status !== HealthStatus::Healthy) {
                $animal->feedings()->create(['fed_at' => now()->subDay()->toDateString(), 'food' => $food, 'portion_kg' => round($portion / 2, 2)]);

                return;
            }

            foreach ([3, 2, 1] as $daysAgo) {
                $animal->feedings()->create(['fed_at' => now()->subDays($daysAgo)->toDateString(), 'food' => $food, 'portion_kg' => $portion]);
            }
        });
    }

    private function foodFor(Diet $diet): string
    {
        return match ($diet) {
            Diet::Herbivore => 'Hay and browse',
            Diet::Carnivore => 'Meat',
            Diet::Omnivore => 'Fruit and protein mix',
            Diet::Insectivore => 'Live insects',
        };
    }
}
