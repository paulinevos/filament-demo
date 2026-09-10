<?php

use App\Models\Animal;
use App\Models\HealthCheck;
use App\Models\Species;

beforeEach(function () {
    $this->lion = Species::factory()->create();
    $this->meerkat = Species::factory()->create();
    $this->simba = Animal::factory()->for($this->lion)->create();
});

it('counts the health checks of every animal of the species', function () {
    $nala = Animal::factory()->for($this->lion)->create();
    HealthCheck::factory()->for($this->simba)->count(2)->create();
    HealthCheck::factory()->for($nala)->create();

    expect($this->lion->fresh()->health_checks_count)->toBe(3)
        ->and($this->meerkat->fresh()->health_checks_count)->toBe(0);
});

it('stops counting a deleted health check', function () {
    $healthCheck = HealthCheck::factory()->for($this->simba)->create();
    HealthCheck::factory()->for($this->simba)->create();

    $healthCheck->delete();

    expect($this->lion->fresh()->health_checks_count)->toBe(1);
});

it('moves the count of an animal that changes species', function () {
    HealthCheck::factory()->for($this->simba)->count(2)->create();

    $this->simba->update(['species_id' => $this->meerkat->getKey()]);

    expect($this->lion->fresh()->health_checks_count)->toBe(0)
        ->and($this->meerkat->fresh()->health_checks_count)->toBe(2);
});

it('stops counting the health checks of a deleted animal', function () {
    HealthCheck::factory()->for($this->simba)->create();
    $this->simba->healthChecks()->delete();

    $this->simba->delete();

    expect($this->lion->fresh()->health_checks_count)->toBe(0);
});
