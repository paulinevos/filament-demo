<?php

use App\Enums\AnimalSex;
use App\Enums\HealthStatus;
use App\Filament\Resources\Animals\Pages\CreateAnimal;
use App\Filament\Resources\Animals\Pages\EditAnimal;
use App\Filament\Resources\Animals\RelationManagers\NotesRelationManager;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\HealthCheck;
use App\Models\Note;
use App\Models\Species;

beforeEach(function () {
    actingAsAdmin();
});

it('creates an animal with embedded traits, tags and health checks through the form', function () {
    $species = Species::factory()->create();
    $enclosure = Enclosure::factory()->create();

    livewire(CreateAnimal::class)
        ->fillForm([
            'name' => 'Kion',
            'species_id' => $species->getKey(),
            'enclosure_id' => $enclosure->getKey(),
            'sex' => AnimalSex::Male->value,
            'health_status' => HealthStatus::InTreatment->value,
            'is_hand_reared' => false,
            'traits' => ['colour' => 'golden', 'temperament' => 'bold'],
            'tags' => ['juvenile', 'crowd-favourite'],
            'healthChecks' => [
                ['checked_at' => '2026-01-10', 'weight_kg' => 150, 'temperature_c' => 38.2],
                ['checked_at' => '2026-06-10', 'weight_kg' => 158, 'temperature_c' => 38.4],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $kion = Animal::query()->where('name', 'Kion')->firstOrFail();

    expect($kion->species->is($species))->toBeTrue()
        ->and($kion->traits)->toBe(['colour' => 'golden', 'temperament' => 'bold'])
        ->and($kion->tags)->toBe(['juvenile', 'crowd-favourite'])
        ->and($kion->healthChecks()->orderBy('sort')->pluck('weight_kg')->map(fn ($weight) => (float) $weight)->all())->toBe([150.0, 158.0]);
});

it('rejects a duplicate animal name', function () {
    Animal::factory()->create(['name' => 'Simba']);

    livewire(CreateAnimal::class)
        ->fillForm([
            'name' => 'Simba',
            'species_id' => Species::factory()->create()->getKey(),
            'sex' => AnimalSex::Female->value,
            'health_status' => HealthStatus::Healthy->value,
            'is_hand_reared' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

it('loads an existing animal into the edit form by its route key', function () {
    $animal = Animal::factory()->create(['name' => 'Nala', 'traits' => ['colour' => 'golden']]);

    livewire(EditAnimal::class, ['record' => $animal->getRouteKey()])
        ->assertOk()
        ->assertSchemaStateSet([
            'name' => 'Nala',
            'traits' => ['colour' => 'golden'],
        ])
        ->fillForm(['name' => 'Nala II'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($animal->refresh()->name)->toBe('Nala II');
});

it('edits an animal that already has health checks and feedings', function () {
    $animal = Animal::factory()->create(['name' => 'Nala']);
    $animal->healthChecks()->createMany(HealthCheck::factory()->count(2)->raw());
    $animal->feedings()->create(['fed_at' => '2026-01-10', 'food' => 'Zebra', 'portion_kg' => 6.5]);

    livewire(EditAnimal::class, ['record' => $animal->getRouteKey()])
        ->assertOk()
        ->fillForm(['name' => 'Nala II'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($animal->refresh()->name)->toBe('Nala II')
        ->and($animal->healthChecks()->count())->toBe(2)
        ->and($animal->feedings()->count())->toBe(1);
});

it('manages polymorphic notes from the relation manager', function () {
    $animal = Animal::factory()->create();
    $note = Note::factory()->create(['noteable_id' => $animal->getKey(), 'body' => 'Existing note', 'is_pinned' => false]);

    livewire(NotesRelationManager::class, [
        'ownerRecord' => $animal,
        'pageClass' => EditAnimal::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$note])
        ->callTableAction('create', data: ['body' => 'Leg injury reviewed', 'is_pinned' => true])
        ->assertHasNoTableActionErrors();

    expect($animal->notes()->count())->toBe(2)
        ->and($animal->notes()->where('is_pinned', true)->value('body'))->toBe('Leg injury reviewed');
});
