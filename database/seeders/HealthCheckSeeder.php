<?php

namespace Database\Seeders;

use App\Enums\HealthStatus;
use App\Models\Animal;
use App\Models\Species;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HealthCheckSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Every animal gets a routine check eighteen and six months ago. Animals
     * that are not healthy get a recent follow-up on top, so the number of
     * checks per animal varies and aggregate columns have something to show.
     */
    public function run(): void
    {
        Animal::query()->orderBy('sort_order')->each(function (Animal $animal): void {
            $animal->healthChecks()->create($this->routineCheck($animal, monthsAgo: 18, weightFactor: 0.97, sort: 1));
            $animal->healthChecks()->create($this->routineCheck($animal, monthsAgo: 6, weightFactor: 1.0, sort: 2));

            if ($animal->health_status === HealthStatus::Healthy) {
                return;
            }

            $animal->healthChecks()->create([
                'checked_at' => now()->subMonth()->toDateString(),
                'weight_kg' => round((float) $animal->weight_kg * 0.95, 2),
                'temperature_c' => 39.1,
                'notes' => 'Follow-up for '.$animal->health_status->getLabel(),
                'sort' => 3,
            ]);
        });

        $this->refreshSpeciesCounters();
    }

    /**
     * Seeding runs without model events, so the observers never keep the counters.
     */
    private function refreshSpeciesCounters(): void
    {
        Species::query()->each(fn (Species $species) => $species->refreshHealthChecksCount());
    }

    /**
     * @return array<string, mixed>
     */
    private function routineCheck(Animal $animal, int $monthsAgo, float $weightFactor, int $sort): array
    {
        return [
            'checked_at' => now()->subMonths($monthsAgo)->toDateString(),
            'weight_kg' => round((float) $animal->weight_kg * $weightFactor, 2),
            'temperature_c' => 38.2,
            'notes' => 'Routine check',
            'sort' => $sort,
        ];
    }
}
