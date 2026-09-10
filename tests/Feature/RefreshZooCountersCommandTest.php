<?php

use App\Models\Animal;
use App\Models\HealthCheck;
use App\Models\Species;

it('repairs counters that drifted from the health checks', function () {
    $lion = Species::factory()->create();
    $meerkat = Species::factory()->create();
    HealthCheck::factory()->for(Animal::factory()->for($lion)->create())->count(2)->create();
    Species::query()->whereKey($lion->getKey())->update(['health_checks_count' => 9]);
    Species::query()->whereKey($meerkat->getKey())->update(['health_checks_count' => 4]);

    $this->artisan('zoo:refresh-counters')->assertSuccessful();

    expect($lion->fresh()->health_checks_count)->toBe(2)
        ->and($meerkat->fresh()->health_checks_count)->toBe(0);
});
