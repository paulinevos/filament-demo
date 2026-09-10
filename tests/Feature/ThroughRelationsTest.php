<?php

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Species;
use App\Models\Zone;

function zoneWithAnimals(): array
{
    $savannah = Zone::factory()->create(['name' => 'Savannah Trail']);
    $coast = Zone::factory()->create(['name' => 'Coast and Dunes']);
    $zebra = Species::factory()->create(['name' => 'Plains Zebra']);
    $meerkat = Species::factory()->create(['name' => 'Meerkat']);

    $plains = Enclosure::factory()->for($savannah)->create(['name' => 'Serengeti Plains']);
    $cove = Enclosure::factory()->for($coast)->create(['name' => 'Penguin Cove']);

    Animal::factory()->for($zebra)->for($plains)->create(['name' => 'Zigzag']);
    Animal::factory()->for($zebra)->for($plains)->create(['name' => 'Dotty']);
    Animal::factory()->for($meerkat)->for($cove)->create(['name' => 'Bill']);

    return [$savannah, $coast];
}

it('reaches the animals of a zone through its enclosures', function () {
    [$savannah, $coast] = zoneWithAnimals();

    expect($savannah->animals->pluck('name')->sort()->values()->all())
        ->toBe(['Dotty', 'Zigzag'])
        ->and($coast->animals->pluck('name')->all())
        ->toBe(['Bill']);
});

it('eager loads the animals of a zone', function () {
    [$savannah] = zoneWithAnimals();

    $zone = Zone::query()->with('animals')->findOrFail($savannah->getKey());

    expect($zone->animals->pluck('name')->sort()->values()->all())
        ->toBe(['Dotty', 'Zigzag']);
});

it('returns an empty collection for a zone whose enclosures hold no animals', function () {
    $empty = Zone::factory()->create(['name' => 'Quarantine']);
    Enclosure::factory()->for($empty)->create(['name' => 'Isolation Ward']);

    expect($empty->animals->pluck('name')->all())->toBe([]);
});
