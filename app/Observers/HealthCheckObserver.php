<?php

namespace App\Observers;

use App\Models\HealthCheck;

/**
 * Keeps the stored health check counter of a species in step with its animals' checks.
 */
class HealthCheckObserver
{
    public function created(HealthCheck $healthCheck): void
    {
        $this->refreshSpeciesCount($healthCheck);
    }

    public function deleted(HealthCheck $healthCheck): void
    {
        $this->refreshSpeciesCount($healthCheck);
    }

    private function refreshSpeciesCount(HealthCheck $healthCheck): void
    {
        $healthCheck->animal?->species?->refreshHealthChecksCount();
    }
}
