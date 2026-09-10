<?php

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\HealthCheck;
use App\Models\Keeper;
use App\Models\Species;
use App\Models\Zone;
use App\Support\Database\MongoDb\ZooMongoBuilder;
use Illuminate\Database\Eloquent\Builder;
use MongoDB\Laravel\Relations\BelongsToMany;

/**
 * Exercises the prototype of the Filament driver hooks directly, with the
 * exact signatures Filament will call once filamentphp/filament#20442 ships.
 */
beforeEach(function () {
    if (! usesMongoDb()) {
        $this->markTestSkipped('The driver hook prototype only exists for MongoDB.');
    }

    $coast = Zone::factory()->create(['name' => 'Coast and Dunes']);
    $alps = Zone::factory()->create(['name' => 'Alpine Ridge']);
    $zebra = Species::factory()->create(['name' => 'Plains Zebra']);
    $aardvark = Species::factory()->create(['name' => 'Aardvark']);
    $meerkat = Species::factory()->create(['name' => 'Meerkat']);
    $cove = Enclosure::factory()->for($coast)->create(['name' => 'Penguin Cove']);
    $ridge = Enclosure::factory()->for($alps)->create(['name' => 'Mighty Mountains']);

    $this->zigzag = Animal::factory()->for($zebra)->for($cove)->create(['name' => 'Zigzag']);
    $this->arnold = Animal::factory()->for($aardvark)->for($ridge)->create(['name' => 'Arnold']);
    $this->bill = Animal::factory()->for($meerkat)->for($cove)->create(['name' => 'Bill']);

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

/**
 * @return list<string>
 */
function animalNames(Builder $query): array
{
    return $query->pluck('name')->all();
}

it('gives zoo models the prototype builder and relationship', function () {
    expect(Animal::query())->toBeInstanceOf(ZooMongoBuilder::class)
        ->and(Enclosure::factory()->create()->keepers())->toBeInstanceOf(BelongsToMany::class);
});

it('reports the current order clauses in Laravel list format', function () {
    expect(Animal::query()->getOrders())->toBe([])
        ->and(Animal::query()->orderBy('name')->orderByDesc('id')->getOrders())->toBe([
            ['column' => 'name', 'direction' => 'asc'],
            ['column' => 'id', 'direction' => 'desc'],
        ]);
});

it('orders by a relationship column in both directions', function () {
    expect(animalNames(Animal::query()->orderByRelation('species', 'name')))->toBe(['Arnold', 'Bill', 'Zigzag'])
        ->and(animalNames(Animal::query()->orderByRelation('species', 'name', 'desc')))->toBe(['Zigzag', 'Bill', 'Arnold']);
});

it('orders by a nested relationship column and keeps later sorts secondary', function () {
    expect(animalNames(Animal::query()->orderByRelation('enclosure.zone', 'name')->orderBy('name')))
        ->toBe(['Arnold', 'Bill', 'Zigzag'])
        ->and(animalNames(Animal::query()->orderByRelation('enclosure.zone', 'name', 'desc')->orderBy('name', 'desc')))
        ->toBe(['Zigzag', 'Bill', 'Arnold']);
});

it('keeps relationship ordering composable with filters and pagination', function () {
    $page = Animal::query()
        ->where('name', '!=', 'Arnold')
        ->orderByRelation('species', 'name', 'desc')
        ->paginate(perPage: 1);

    expect($page->total())->toBe(2)
        ->and($page->items()[0]->name)->toBe('Zigzag');
});

it('orders by every relationship aggregate function', function (string $function, string $column, string $direction, array $expected) {
    expect(animalNames(Animal::query()->orderByRelationAggregate('healthChecks', $column, $function, $direction)))->toBe($expected);
})->with([
    'count desc' => ['count', '*', 'desc', ['Zigzag', 'Bill', 'Arnold']],
    'sum asc' => ['sum', 'weight_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
    'avg desc' => ['avg', 'weight_kg', 'desc', ['Zigzag', 'Arnold', 'Bill']],
    'min asc' => ['min', 'weight_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
    'max asc' => ['max', 'weight_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
]);

it('orders by the existence of related records', function () {
    $lonely = Animal::factory()->create(['name' => 'Lonely']);

    $names = animalNames(Animal::query()->orderByRelationAggregate('healthChecks', '*', 'exists')->orderBy('name'));

    expect($names[0])->toBe($lonely->name)
        ->and($names)->toHaveCount(4);
});

it('applies the relationship callback before aggregating', function () {
    $recentChecks = fn (Builder $query) => $query->where('checked_at', '>=', now()->subYear());

    expect(animalNames(Animal::query()->orderByRelationAggregate('healthChecks', '*', 'count', 'desc', $recentChecks)->orderBy('name')))
        ->toBe(['Bill', 'Arnold', 'Zigzag']);
});

it('orders by every aggregate function of an embedded relationship', function (string $function, string $column, string $direction, array $expected) {
    expect(animalNames(Animal::query()->orderByRelationAggregate('feedings', $column, $function, $direction)))->toBe($expected);
})->with([
    'count desc' => ['count', '*', 'desc', ['Zigzag', 'Bill', 'Arnold']],
    'sum asc' => ['sum', 'portion_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
    'avg desc' => ['avg', 'portion_kg', 'desc', ['Zigzag', 'Arnold', 'Bill']],
    'min asc' => ['min', 'portion_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
    'max asc' => ['max', 'portion_kg', 'asc', ['Bill', 'Arnold', 'Zigzag']],
])->skip('orderByRelationAggregate() does not support embedded relations yet (PHPLARA-337)');

it('applies the relationship callback before aggregating an embedded relationship', function () {
    $recentFeedings = fn (Builder $query) => $query->where('fed_at', '>=', now()->subMonth());

    expect(animalNames(Animal::query()->orderByRelationAggregate('feedings', '*', 'count', 'desc', $recentFeedings)->orderBy('name')))
        ->toBe(['Bill', 'Arnold', 'Zigzag']);
})->skip('orderByRelationAggregate() does not support embedded relations yet (PHPLARA-337)');

it('filters by a constrained count of an embedded relationship', function () {
    $recentFeedings = fn (Builder $query) => $query->where('fed_at', '>=', now()->subMonth());

    expect(animalNames(Animal::query()->whereHas('feedings', $recentFeedings, '>=', 2)))->toBe(['Bill'])
        ->and(animalNames(Animal::query()->whereHas('feedings', $recentFeedings, '=', 1)))->toBe(['Arnold'])
        ->and(Animal::query()->whereHas('feedings', $recentFeedings, '>=', 1)->paginate()->total())->toBe(2);
});

it('filters by an aggregate of an embedded relationship', function () {
    $large = Animal::query()->whereRelationAggregate('feedings', 'portion_kg', 'sum', '>=', 10);

    expect(animalNames($large))->toBe(['Zigzag']);
})->skip('whereRelationAggregate() does not support embedded relations yet');

it('counts an embedded relationship with constraints', function () {
    $recentFeedings = fn (Builder $query) => $query->where('fed_at', '>=', now()->subMonth());

    expect(Animal::query()->withCount(['feedings as recent_feedings_count' => $recentFeedings])->orderBy('name')->pluck('recent_feedings_count', 'name')->all())
        ->toBe(['Arnold' => 1, 'Bill' => 2, 'Zigzag' => 0]);
})->skip('a constrained aggregate of an embedded relation throws (PHPLARA-330)');

it('filters by a relationship aggregate and counts pages correctly', function () {
    $heavy = Animal::query()->whereRelationAggregate('healthChecks', 'weight_kg', 'sum', '>=', 300);
    $light = Animal::query()->whereRelationAggregate('healthChecks', 'weight_kg', 'avg', '<', 150);

    expect(animalNames($heavy))->toBe(['Zigzag'])
        ->and($heavy->count())->toBe(1)
        ->and($light->paginate()->total())->toBe(2)
        ->and(animalNames($light->orderBy('name')))->toBe(['Arnold', 'Bill']);
});

it('lists only the records that are not attached yet', function () {
    $enclosure = Enclosure::factory()->create();
    $attached = Keeper::factory()->create(['name' => 'Attached']);
    $free = Keeper::factory()->create(['name' => 'Free']);
    $enclosure->keepers()->attach($attached);

    $unattached = $enclosure->refresh()->keepers()->newUnattachedQuery();

    expect($unattached->pluck('name')->all())->toBe([$free->name]);
});
