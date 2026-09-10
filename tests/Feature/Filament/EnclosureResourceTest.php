<?php

use App\Enums\HabitatType;
use App\Enums\KeeperRole;
use App\Filament\Resources\Enclosures\Pages\CreateEnclosure;
use App\Filament\Resources\Enclosures\Pages\EditEnclosure;
use App\Filament\Resources\Enclosures\Pages\ListEnclosures;
use App\Filament\Resources\Enclosures\RelationManagers\AnimalsRelationManager;
use App\Filament\Resources\Enclosures\RelationManagers\KeepersRelationManager;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Keeper;
use App\Models\Zone;
use Filament\Forms\Components\Select;

beforeEach(function () {
    actingAsAdmin();
});

it('creates an enclosure and syncs keepers through a multiple select', function () {
    skipUntilFilamentDriverHooks('RelationshipJoiner::prepareQueryForNoConstraints without pivot join');

    $zone = Zone::factory()->create();
    $keepers = Keeper::factory()->count(2)->create();

    livewire(CreateEnclosure::class)
        ->fillForm([
            'name' => 'Lemur Grove',
            'zone_id' => $zone->getKey(),
            'habitat_type' => HabitatType::Rainforest->value,
            'size_sqm' => 300,
            'max_capacity' => 10,
            'is_open' => true,
            'keepers' => $keepers->modelKeys(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $enclosure = Enclosure::query()->where('name', 'Lemur Grove')->firstOrFail();

    expect($enclosure->zone->is($zone))->toBeTrue()
        ->and($enclosure->keepers()->pluck('name')->sort()->values()->all())->toBe($keepers->pluck('name')->sort()->values()->all());
})->group('mongodb-hook');

it('renders the edit form with every belongs-to-many component and detaches a keeper', function () {
    skipUntilFilamentDriverHooks('RelationshipJoiner::prepareQueryForNoConstraints without pivot join');

    $enclosure = Enclosure::factory()->create();
    [$kept, $removed] = Keeper::factory()->count(2)->create();
    $enclosure->keepers()->attach([$kept->getKey(), $removed->getKey()]);

    livewire(EditEnclosure::class, ['record' => $enclosure->getRouteKey()])
        ->assertOk()
        ->fillForm(['keepers' => [$kept->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($enclosure->keepers()->pluck('name')->all())->toBe([$kept->name]);
})->group('mongodb-hook');

it('sorts and filters enclosures by zone and by keeper count', function () {
    skipUntilFilamentDriverHooks('orderByRelation and orderByRelationAggregate');

    $coast = Zone::factory()->create(['name' => 'Coast']);
    $alps = Zone::factory()->create(['name' => 'Alps']);
    $cove = Enclosure::factory()->for($coast)->create(['name' => 'Cove']);
    $ridge = Enclosure::factory()->for($alps)->create(['name' => 'Ridge']);
    $ridge->keepers()->attach(Keeper::factory()->count(2)->create());
    Animal::factory()->for($cove)->count(2)->create(['weight_kg' => 10]);

    livewire(ListEnclosures::class)
        ->sortTable('zone.name')
        ->assertCanSeeTableRecords([$ridge, $cove], inOrder: true)
        ->sortTable('keepers_count', 'desc')
        ->assertCanSeeTableRecords([$ridge, $cove], inOrder: true)
        ->sortTable('animals_sum_weight_kg', 'desc')
        ->assertCanSeeTableRecords([$cove, $ridge], inOrder: true)
        ->filterTable('zone', $coast->getKey())
        ->assertCanSeeTableRecords([$cove])
        ->assertCanNotSeeTableRecords([$ridge]);
})->group('mongodb-hook');

it('associates and dissociates animals from the relation manager', function () {
    $enclosure = Enclosure::factory()->create();
    $stray = Animal::factory()->create(['name' => 'Stray', 'enclosure_id' => null]);

    $relationManager = livewire(AnimalsRelationManager::class, [
        'ownerRecord' => $enclosure,
        'pageClass' => EditEnclosure::class,
    ]);

    $relationManager
        ->assertCountTableRecords(0)
        ->callTableAction('associate', data: ['recordId' => $stray->getKey()])
        ->assertHasNoTableActionErrors()
        ->assertCountTableRecords(1);

    expect($stray->refresh()->enclosure->is($enclosure))->toBeTrue();

    $relationManager
        ->callTableAction('dissociate', $stray)
        ->assertHasNoTableActionErrors()
        ->assertCountTableRecords(0);

    expect($stray->refresh()->enclosure_id)->toBeNull();
});

it('attaches a keeper with pivot values and detaches them again', function () {
    skipOnMongoDb('Attaching with pivot values has no storage in the ID-array pivot model');

    $enclosure = Enclosure::factory()->create();
    $keeper = Keeper::factory()->create(['name' => 'Ada Obi']);

    $relationManager = livewire(KeepersRelationManager::class, [
        'ownerRecord' => $enclosure,
        'pageClass' => EditEnclosure::class,
    ]);

    $relationManager
        ->callTableAction('attach', data: [
            'recordId' => $keeper->getKey(),
            'role' => KeeperRole::Lead->value,
            'assigned_at' => '2026-01-15',
        ])
        ->assertHasNoTableActionErrors()
        ->assertCanSeeTableRecords([$keeper]);

    expect($enclosure->keepers()->count())->toBe(1);

    $relationManager
        ->callTableAction('detach', $keeper)
        ->assertHasNoTableActionErrors();

    expect($enclosure->keepers()->count())->toBe(0);
})->group('mongodb-gap');

it('stores and shows pivot values on the keepers relation manager', function () {
    skipOnMongoDb('BelongsToMany pivot values have no storage in the ID-array pivot model');

    $enclosure = Enclosure::factory()->create();
    $keeper = Keeper::factory()->create();
    $enclosure->keepers()->attach($keeper, ['role' => KeeperRole::Support->value, 'assigned_at' => '2026-02-01']);

    livewire(KeepersRelationManager::class, [
        'ownerRecord' => $enclosure,
        'pageClass' => EditEnclosure::class,
    ])
        ->assertTableColumnStateSet('pivot.role', KeeperRole::Support->value, $keeper);
})->group('mongodb-gap');

it('only offers unattached keepers when attaching from the select', function () {
    skipUntilFilamentDriverHooks('RelationshipJoiner::prepareQueryForNoConstraints without pivot join');

    $enclosure = Enclosure::factory()->create();
    $attached = Keeper::factory()->create(['name' => 'Attached']);
    $free = Keeper::factory()->create(['name' => 'Free']);
    $enclosure->keepers()->attach($attached);

    livewire(KeepersRelationManager::class, [
        'ownerRecord' => $enclosure,
        'pageClass' => EditEnclosure::class,
    ])
        ->mountTableAction('attach')
        ->assertSchemaComponentExists(
            'recordId',
            checkComponentUsing: fn (Select $select): bool => collect($select->getOptionsForJs())->pluck('label')->all() === ['Free'],
        );
})->group('mongodb-hook');

it('searches the attach record select case-insensitively by name and email', function () {
    skipUntilFilamentDriverHooks('RelationshipJoiner::prepareQueryForNoConstraints without pivot join');

    $enclosure = Enclosure::factory()->create();
    $ada = Keeper::factory()->create(['name' => 'Ada Obi', 'email' => 'ada.obic@example.com']);
    Keeper::factory()->create(['name' => 'Liam Cheng', 'email' => 'liam@example.com']);

    livewire(KeepersRelationManager::class, [
        'ownerRecord' => $enclosure,
        'pageClass' => EditEnclosure::class,
    ])
        ->mountTableAction('attach')
        ->assertSchemaComponentExists(
            'recordId',
            checkComponentUsing: fn (Select $select): bool => collect($select->getSearchResultsForJs('OBI'))->pluck('value')->all() === [(string) $ada->getKey()],
        );
})->group('mongodb-hook');
