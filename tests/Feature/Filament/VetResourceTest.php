<?php

use App\Filament\Resources\Vets\Pages\ListVets;
use App\Models\Animal;
use App\Models\HealthCheck;
use App\Models\Vet;

beforeEach(function () {
    actingAsAdmin();

    $this->busy = Vet::factory()->create(['name' => 'Dr. Busy']);
    $this->idle = Vet::factory()->create(['name' => 'Dr. Idle']);

    $animal = Animal::factory()->create(['vet_id' => $this->busy->getKey()]);
    HealthCheck::factory()->for($animal)->count(2)->create();
});

it('counts the health checks of a vet per record', function () {
    livewire(ListVets::class)
        ->assertTableColumnStateSet('health_checks_total', 2, $this->busy)
        ->assertTableColumnStateSet('health_checks_total', 0, $this->idle);
});

it('filters the vets that performed health checks', function () {
    livewire(ListVets::class)
        ->filterTable('has_health_checks')
        ->assertCanSeeTableRecords([$this->busy])
        ->assertCanNotSeeTableRecords([$this->idle]);
});

it('cannot aggregate the hybrid through relation in a SQL subquery', function () {
    if (! usesMongoDb()) {
        $this->markTestSkipped('A SQL vet reaches a SQL chain with a join when the zoo runs on SQL.');
    }

    expect(fn () => Vet::query()->withCount('healthChecks')->get())
        ->toThrow(LogicException::class, 'Aggregating the hybrid through relation');
});
