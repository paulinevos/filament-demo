<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Vet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class VetSeeder extends Seeder
{
    use WithoutModelEvents;

    private const array BUSY_VETS = ['Dr. Amara Okafor', 'Dr. Jonas Lindqvist', 'Dr. Priya Raman'];

    private const string IDLE_VET = 'Dr. Mateo Silva';

    /**
     * The animals are shared out round-robin over the busy vets, so each has
     * health checks to reach through the animals. The idle vet has none, which
     * gives the "has health checks" filter something to exclude.
     */
    public function run(): void
    {
        $busyVets = collect(self::BUSY_VETS)->map(fn (string $name) => Vet::query()->create(['name' => $name]));

        Vet::query()->create(['name' => self::IDLE_VET]);

        Animal::query()->orderBy('sort_order')->get()->each(
            fn (Animal $animal, int $position) => $animal->forceFill(['vet_id' => $busyVets[$position % $busyVets->count()]->getKey()])->save(),
        );
    }
}
