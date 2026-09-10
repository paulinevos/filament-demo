<?php

use App\Filament\Resources\Species\Pages\EditSpecies;
use App\Filament\Resources\Species\Pages\ListSpecies;
use App\Filament\Resources\Species\Pages\ViewSpecies;
use App\Filament\Resources\Species\RelationManagers\AnimalsRelationManager;
use App\Models\Animal;
use App\Models\HealthCheck;
use App\Models\Species;

beforeEach(function () {
    actingAsAdmin();

    $this->lion = Species::factory()->create(['name' => 'African Lion', 'image' => 'images/animals/african-lion.png']);
    $this->meerkat = Species::factory()->create(['name' => 'Meerkat']);
    $this->dodo = Species::factory()->create(['name' => 'Dodo']);

    Animal::factory()->for($this->lion)->create(['weight_kg' => 180]);
    Animal::factory()->for($this->lion)->create(['weight_kg' => 140]);
    Animal::factory()->for($this->meerkat)->count(3)->create(['weight_kg' => 1]);
});

it('sorts species by a relationship aggregate', function (string $column, string $direction, array $expectedOrder) {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListSpecies::class)
        ->sortTable($column, $direction)
        ->assertCanSeeTableRecords(array_map(fn (string $species) => $this->{$species}, $expectedOrder), inOrder: true);
})->group('mongodb-hook')->with([
    'count desc' => ['animals_count', 'desc', ['meerkat', 'lion', 'dodo']],
    'exists desc' => ['animals_exists', 'desc', ['lion', 'dodo']],
    'exists asc' => ['animals_exists', 'asc', ['dodo', 'meerkat']],
    'average desc' => ['animals_avg_weight_kg', 'desc', ['lion', 'meerkat', 'dodo']],
    'sum asc' => ['animals_sum_weight_kg', 'asc', ['dodo', 'meerkat', 'lion']],
    'minimum desc' => ['animals_min_weight_kg', 'desc', ['lion', 'meerkat', 'dodo']],
    'maximum asc' => ['animals_max_weight_kg', 'asc', ['dodo', 'meerkat', 'lion']],
]);

it('shows hydrated aggregate values per species', function () {
    livewire(ListSpecies::class)
        ->assertTableColumnStateSet('animals_count', 2, $this->lion)
        ->assertTableColumnStateSet('animals_avg_weight_kg', 160, $this->lion)
        ->assertTableColumnStateSet('animals_sum_weight_kg', 3, $this->meerkat)
        ->assertTableColumnStateSet('animals_exists', false, $this->dodo);
});

it('shows and sorts the stored health check counter of a species', function () {
    HealthCheck::factory()->for($this->lion->animals()->first())->count(2)->create();

    livewire(ListSpecies::class)
        ->assertTableColumnStateSet('health_checks_count', 2, $this->lion)
        ->sortTable('health_checks_count', 'desc')
        ->assertCanSeeTableRecords([$this->lion, $this->dodo], inOrder: true);
});

it('renders the species view page with its picture and animals infolist', function () {
    livewire(ViewSpecies::class, ['record' => $this->lion->getRouteKey()])
        ->assertOk()
        ->assertSee('African Lion')
        ->assertSee(asset('images/animals/african-lion.png'))
        ->assertSee($this->lion->animals()->first()->name);
});

it('associates an animal of another species from the relation manager', function () {
    $stray = Animal::factory()->for($this->dodo)->create(['name' => 'Stray']);

    livewire(AnimalsRelationManager::class, [
        'ownerRecord' => $this->lion,
        'pageClass' => EditSpecies::class,
    ])
        ->assertCountTableRecords(2)
        ->callTableAction('associate', data: ['recordId' => $stray->getKey()])
        ->assertHasNoTableActionErrors()
        ->assertCountTableRecords(3);

    expect($stray->refresh()->species->is($this->lion))->toBeTrue();
});
