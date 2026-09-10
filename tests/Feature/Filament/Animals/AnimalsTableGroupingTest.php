<?php

use App\Enums\HealthStatus;
use App\Filament\Resources\Animals\Pages\ListAnimals;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Species;
use App\Models\Zone;
use Filament\Actions\Exports\Models\Export;

beforeEach(function () {
    actingAsAdmin();

    $zone = Zone::factory()->create(['name' => 'Savannah Trail']);
    $lion = Species::factory()->create(['name' => 'African Lion']);
    $meerkat = Species::factory()->create(['name' => 'Meerkat']);
    $plains = Enclosure::factory()->for($zone)->create();

    $this->simba = Animal::factory()->for($lion)->for($plains)->create(['name' => 'Simba', 'weight_kg' => 180, 'birth_date' => '2019-04-10', 'health_status' => HealthStatus::Healthy, 'sort_order' => 1]);
    $this->nala = Animal::factory()->for($lion)->for($plains)->create(['name' => 'Nala', 'weight_kg' => 140, 'birth_date' => '2019-04-10', 'health_status' => HealthStatus::UnderObservation, 'sort_order' => 2]);
    $this->bill = Animal::factory()->for($meerkat)->for($plains)->create(['name' => 'Bill', 'weight_kg' => 1, 'birth_date' => '2022-10-10', 'health_status' => HealthStatus::Healthy, 'sort_order' => 3]);
});

it('groups animals by a relationship attribute, a date and a nested relationship attribute', function () {
    skipUntilFilamentDriverHooks('orderByRelation');

    livewire(ListAnimals::class)
        ->set('tableGrouping', 'species.name')
        ->assertOk()
        ->assertSee('African Lion')
        ->assertCanSeeTableRecords([$this->nala, $this->simba, $this->bill], inOrder: true)
        ->set('tableGrouping', 'birth_date')
        ->assertOk()
        ->assertSee('Oct 10, 2022')
        ->set('tableGrouping', 'enclosure.zone.name')
        ->assertOk()
        ->assertSee('Savannah Trail');
})->group('mongodb-hook');

it('summarises the weight column over the whole table', function () {
    skipUntilFilamentDriverHooks('native summaries');

    livewire(ListAnimals::class)
        ->assertTableColumnSummarySet('weight_kg', 'sum', 321)
        ->assertTableColumnSummarySet('weight_kg', 'average', 107)
        ->assertTableColumnSummarySet('weight_kg', 'range', [1, 180])
        ->assertTableColumnSummarySet('name', 'count', 3);
})->group('mongodb-hook');

it('summarises per group when grouped by species', function () {
    skipUntilFilamentDriverHooks('native summaries');

    livewire(ListAnimals::class)
        ->set('tableGrouping', 'species.name')
        ->assertOk()
        ->assertSee('321');
})->group('mongodb-hook');

it('lists the distinct values of a summary while grouped by a relationship', function () {
    skipUntilFilamentDriverHooks('native summaries');

    livewire(ListAnimals::class)
        ->set('tableGrouping', 'species.name')
        ->assertOk()
        ->assertSee('African Lion');
})->group('mongodb-hook');

it('titles a group by the label of an enum', function () {
    livewire(ListAnimals::class)
        ->set('tableGrouping', 'health_status')
        ->assertOk()
        ->assertSee('Under observation');
});

it('reorders animals by drag and drop', function () {
    skipUntilFilamentDriverHooks('reorderRecords');

    livewire(ListAnimals::class)
        ->call('reorderTable', [$this->bill->getKey(), $this->simba->getKey(), $this->nala->getKey()]);

    expect(Animal::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['Bill', 'Simba', 'Nala']);
})->group('mongodb-hook');

it('shows every record when the per-page option is set to all', function () {
    livewire(ListAnimals::class)
        ->set('tableRecordsPerPage', 'all')
        ->assertCountTableRecords(3);
});

it('deletes the selected animals in bulk', function () {
    livewire(ListAnimals::class)
        ->callTableBulkAction('delete', [$this->simba, $this->bill])
        ->assertHasNoTableBulkActionErrors();

    expect(Animal::query()->pluck('name')->all())->toBe(['Nala']);
});

it('exports the animals table including relationship and aggregate columns', function () {
    livewire(ListAnimals::class)
        ->callAction('export')
        ->assertHasNoActionErrors();

    $export = Export::query()->firstOrFail();

    expect($export->successful_rows)->toBe(3)
        ->and($export->total_rows)->toBe(3);
});
