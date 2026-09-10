<?php

namespace App\Observers;

use App\Models\Animal;
use App\Models\Species;

/**
 * An animal moving between species, or leaving the zoo, takes its health checks with it.
 */
class AnimalObserver
{
    public function updated(Animal $animal): void
    {
        if (! $animal->wasChanged('species_id')) {
            return;
        }

        Species::query()
            ->whereKey([$animal->getOriginal('species_id'), $animal->species_id])
            ->each(fn (Species $species) => $species->refreshHealthChecksCount());
    }

    public function deleted(Animal $animal): void
    {
        $animal->species?->refreshHealthChecksCount();
    }
}
