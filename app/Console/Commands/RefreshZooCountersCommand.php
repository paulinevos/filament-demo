<?php

namespace App\Console\Commands;

use App\Models\Species;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('zoo:refresh-counters')]
#[Description('Recompute the stored counters (health checks per species) from their source records')]
class RefreshZooCountersCommand extends Command
{
    public function handle(): int
    {
        $refreshed = 0;

        Species::query()->each(function (Species $species) use (&$refreshed): void {
            $species->refreshHealthChecksCount();
            $refreshed++;
        });

        $this->components->info("Refreshed the health check counter of {$refreshed} species.");

        return self::SUCCESS;
    }
}
