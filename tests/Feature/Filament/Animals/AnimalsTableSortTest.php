<?php

use App\Filament\Resources\Animals\Pages\ListAnimals;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\HealthCheck;
use App\Models\Species;
use App\Models\Zone;

beforeEach(function () {
    actingAsAdmin();

    $coast = Zone::factory()->create(['name' => 'Coast and Dunes']);
    $alps = Zone::factory()->create(['name' => 'Alpine Ridge']);
    $zebra = Species::factory()->create(['name' => 'Plains Zebra']);
    $aardvark = Species::factory()->create(['name' => 'Aardvark']);
    $meerkat = Species::factory()->create(['name' => 'Meerkat']);
    $cove = Enclosure::factory()->for($coast)->create(['name' => 'Penguin Cove']);
    $ridge = Enclosure::factory()->for($alps)->create(['name' => 'Mighty Mountains']);

    $this->zigzag = Animal::factory()->for($zebra)->for($cove)->create(['name' => 'Zigzag', 'weight_kg' => 300]);
    $this->arnold = Animal::factory()->for($aardvark)->for($ridge)->create(['name' => 'Arnold', 'weight_kg' => 60]);
    $this->bill = Animal::factory()->for($meerkat)->for($cove)->create(['name' => 'Bill', 'weight_kg' => 1]);

    HealthCheck::factory()->for($this->zigzag)->count(3)->create(['weight_kg' => 290, 'checked_at' => now()->subYears(2)]);
    HealthCheck::factory()->for($this->arnold)->create(['weight_kg' => 65, 'checked_at' => now()->subMonth()]);
    HealthCheck::factory()->for($this->bill)->count(2)->create(['weight_kg' => 1.2, 'checked_at' => now()->subMonths(2)]);

    foreach (range(1, 3) as $feeding) {
        $this->zigzag->feedings()->create(['food' => 'Hay', 'portion_kg' => 8, 'fed_at' => now()->subMonths(2)]);
    }
    $this->arnold->feedings()->create(['food' => 'Termites', 'portion_kg' => 2, 'fed_at' => now()->subWeek()]);
    foreach (range(1, 2) as $feeding) {
        $this->bill->feedings()->create(['food' => 'Crickets', 'portion_kg' => 0.1, 'fed_at' => now()->subDays(3)]);
    }
});

it('sorts animals by a relationship column', function () {
    skipUntilFilamentDriverHooks('orderByRelation');

    livewire(ListAnimals::class)
        ->sortTable('species.name')
        ->assertCanSeeTableRecords([$this->arnold, $this->bill, $this->zigzag], inOrder: true)
        ->sortTable('species.name', 'desc')
        ->assertCanSeeTableRecords([$this->zigzag, $this->bill, $this->arnold], inOrder: true);
})->group('mongodb-hook');

it('sorts animals by a nested relationship column, breaking ties with the default name sort', function () {
    skipUntilFilamentDriverHooks('orderByRelation');

    livewire(ListAnimals::class)
        ->sortTable('enclosure.zone.name')
        ->assertCanSeeTableRecords([$this->arnold, $this->bill, $this->zigzag], inOrder: true)
        ->sortTable('enclosure.zone.name', 'desc')
        ->assertCanSeeTableRecords([$this->bill, $this->zigzag, $this->arnold], inOrder: true);
})->group('mongodb-hook');

it('sorts animals by an embedded document attribute', function () {
    skipOnMongoDb('laravel-mongodb Grammar::prepareFieldsForQuery() moves a renamed "->" sort key to the end, so the secondary default sort wins');

    $this->zigzag->update(['traits' => ['colour' => 'striped']]);
    $this->arnold->update(['traits' => ['colour' => 'brown']]);
    $this->bill->update(['traits' => ['colour' => 'tawny']]);

    livewire(ListAnimals::class)
        ->sortTable('traits.colour')
        ->assertCanSeeTableRecords([$this->arnold, $this->zigzag, $this->bill], inOrder: true);
})->group('mongodb-bug');

it('sorts animals by a relationship count', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListAnimals::class)
        ->sortTable('health_checks_count', 'desc')
        ->assertCanSeeTableRecords([$this->zigzag, $this->bill, $this->arnold], inOrder: true);
})->group('mongodb-hook');

it('sorts animals by a constrained and aliased relationship count', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListAnimals::class)
        ->sortTable('recent_checks_count', 'desc')
        ->assertCanSeeTableRecords([$this->bill, $this->arnold, $this->zigzag], inOrder: true);
})->group('mongodb-hook');

it('sorts animals by a relationship maximum', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListAnimals::class)
        ->sortTable('health_checks_max_weight_kg')
        ->assertCanSeeTableRecords([$this->bill, $this->arnold, $this->zigzag], inOrder: true);
})->group('mongodb-hook');

it('sorts animals by an embedded relationship count', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');
    skipOnMongoDb('orderByRelationAggregate() does not support embedded relations yet (PHPLARA-337)');

    livewire(ListAnimals::class)
        ->sortTable('feedings_count', 'desc')
        ->assertCanSeeTableRecords([$this->zigzag, $this->bill, $this->arnold], inOrder: true);
})->group('mongodb-gap');

it('sorts animals by a constrained and aliased embedded relationship count', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');
    skipOnMongoDb('a constrained aggregate of an embedded relation throws (PHPLARA-330), and orderByRelationAggregate() does not support embedded relations yet (PHPLARA-337)');

    livewire(ListAnimals::class)
        ->sortTable('recent_feedings_count', 'desc')
        ->assertCanSeeTableRecords([$this->bill, $this->arnold, $this->zigzag], inOrder: true);
})->group('mongodb-gap');

it('sorts animals by an embedded relationship maximum', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');
    skipOnMongoDb('orderByRelationAggregate() does not support embedded relations yet (PHPLARA-337)');

    livewire(ListAnimals::class)
        ->sortTable('feedings_max_portion_kg')
        ->assertCanSeeTableRecords([$this->bill, $this->arnold, $this->zigzag], inOrder: true);
})->group('mongodb-gap');

it('shows the hydrated embedded relationship aggregates for each row', function () {
    livewire(ListAnimals::class)
        ->assertTableColumnStateSet('feedings_count', 3, $this->zigzag)
        ->assertTableColumnStateSet('feedings_max_portion_kg', 2, $this->arnold);
});

it('shows the hydrated constrained embedded relationship count for each row', function () {
    skipOnMongoDb('a constrained aggregate of an embedded relation throws (PHPLARA-330)');

    livewire(ListAnimals::class)
        ->assertTableColumnStateSet('recent_feedings_count', 0, $this->zigzag)
        ->assertTableColumnStateSet('recent_feedings_count', 2, $this->bill);
})->group('mongodb-gap');

it('shows the hydrated relationship aggregates for each row', function () {
    livewire(ListAnimals::class)
        ->assertTableColumnStateSet('health_checks_count', 3, $this->zigzag)
        ->assertTableColumnStateSet('recent_checks_count', 0, $this->zigzag)
        ->assertTableColumnStateSet('health_checks_max_weight_kg', 65, $this->arnold);
});

it('applies the default sort by name', function () {
    livewire(ListAnimals::class)
        ->assertCanSeeTableRecords([$this->arnold, $this->bill, $this->zigzag], inOrder: true);
});
