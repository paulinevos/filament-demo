<?php

use App\Enums\HealthStatus;
use App\Enums\KeeperRole;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\HealthCheck;
use App\Models\Keeper;
use App\Models\Note;
use App\Models\Species;
use App\Models\TicketSale;
use App\Models\TicketType;
use App\Models\Vet;
use App\Models\Zone;

it('seeds a populated demo dataset', function () {
    $this->seed();

    expect(Zone::count())->toBe(4)
        ->and(Species::count())->toBe(14)
        ->and(Enclosure::count())->toBe(10)
        ->and(Enclosure::whereDoesntHave('zone')->count())->toBe(0)
        ->and(Keeper::count())->toBe(6)
        ->and(Animal::count())->toBe(43)
        ->and(Animal::whereDoesntHave('species')->count())->toBe(0)
        ->and(Animal::whereDoesntHave('enclosure')->count())->toBe(0)
        ->and(Note::count())->toBe(5)
        ->and(TicketType::count())->toBe(6)
        ->and(TicketSale::count())->toBe(30)
        ->and(TicketSale::whereDoesntHave('ticketType')->count())->toBe(0);
});

it('gives every animal two routine checks and unwell animals a follow-up', function () {
    $this->seed();

    $unwellAnimals = Animal::query()->where('health_status', '!=', HealthStatus::Healthy->value)->count();

    expect(HealthCheck::count())->toBe(Animal::count() * 2 + $unwellAnimals)
        ->and($unwellAnimals)->toBeGreaterThan(0);
});

it('feeds healthy animals daily and unwell animals once, with an older feeding for everyone', function () {
    $this->seed();

    $animals = Animal::query()->withCount('feedings')->get();
    $unwellAnimals = $animals->where('health_status', '!=', HealthStatus::Healthy)->count();

    expect($animals->sum('feedings_count'))->toBe($animals->count() * 4 - $unwellAnimals * 2)
        ->and($animals->firstWhere('name', 'Simba')->feedings_count)->toBe(4)
        ->and($animals->firstWhere('name', 'Kion')->feedings_count)->toBe(2);
});

it('links keepers to the enclosures they care for', function () {
    $this->seed();

    $keeper = Keeper::query()->where('email', 'liam.cheng@willowcreek-zoo.test')->first();

    expect($keeper->enclosures)->toHaveCount(3);
});

it('records the role of a keeper on each assignment', function () {
    skipOnMongoDb('BelongsToMany pivot values have no storage in the ID-array pivot model');

    $this->seed();

    $keeper = Keeper::query()->where('email', 'liam.cheng@willowcreek-zoo.test')->first();
    $leadAssignment = $keeper->enclosures->firstWhere('name', 'Serengeti Plains');

    expect($leadAssignment->pivot->role)->toBe(KeeperRole::Lead->value);
})->group('mongodb-gap');

it('stores animal traits as structured data', function () {
    $this->seed();

    $simba = Animal::query()->where('name', 'Simba')->first();

    expect($simba->traits['colour'])->toBe('golden')
        ->and($simba->tags)->toContain('crowd-favourite');
});

it('casts animal health status to its enum', function () {
    $this->seed();

    $kion = Animal::query()->where('name', 'Kion')->first();

    expect($kion->health_status)->toBe(HealthStatus::InTreatment);
});

it('shares the animals over the vets and leaves one vet idle', function () {
    $this->seed();

    $vetsWithHealthChecks = Vet::query()->has('healthChecks')->count();

    expect(Vet::count())->toBe(4)
        ->and(Animal::whereNull('vet_id')->count())->toBe(0)
        ->and($vetsWithHealthChecks)->toBe(3);
});
