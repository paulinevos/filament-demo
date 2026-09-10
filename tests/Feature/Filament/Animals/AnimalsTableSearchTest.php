<?php

use App\Filament\Resources\Animals\AnimalResource;
use App\Filament\Resources\Animals\Pages\ListAnimals;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Species;
use App\Models\Zone;

beforeEach(function () {
    actingAsAdmin();

    $savannah = Zone::factory()->create(['name' => 'Savannah Trail']);
    $himalaya = Zone::factory()->create(['name' => 'Himalaya Heights']);
    $lion = Species::factory()->create(['name' => 'African Lion', 'image' => 'images/animals/african-lion.png']);
    $leopard = Species::factory()->create(['name' => 'Snow Leopard']);
    $plains = Enclosure::factory()->for($savannah)->create(['name' => 'Serengeti Plains']);
    $mountains = Enclosure::factory()->for($himalaya)->create(['name' => 'Mighty Mountains']);

    $this->simba = Animal::factory()->for($lion)->for($plains)->create(['name' => 'Simba', 'traits' => ['colour' => 'golden']]);
    $this->nala = Animal::factory()->for($lion)->for($plains)->create(['name' => 'Nala', 'traits' => ['colour' => 'golden']]);
    $this->tashi = Animal::factory()->for($leopard)->for($mountains)->create(['name' => 'Tashi', 'traits' => ['colour' => 'smoky grey']]);
});

it('renders the animals list', function () {
    livewire(ListAnimals::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$this->simba, $this->nala, $this->tashi]);
});

it('shows the picture of the species next to each animal', function () {
    livewire(ListAnimals::class)
        ->assertTableColumnStateSet('species.image', asset('images/animals/african-lion.png'), $this->simba)
        ->assertTableColumnStateSet('species.image', null, $this->tashi);
});

it('searches animals by their own name case-insensitively', function () {
    livewire(ListAnimals::class)
        ->searchTable('SIMBA')
        ->assertCanSeeTableRecords([$this->simba])
        ->assertCanNotSeeTableRecords([$this->nala, $this->tashi]);
});

it('searches animals through a relationship column', function () {
    livewire(ListAnimals::class)
        ->searchTable('lion')
        ->assertCanSeeTableRecords([$this->simba, $this->nala])
        ->assertCanNotSeeTableRecords([$this->tashi]);
});

it('searches animals through a nested relationship column', function () {
    livewire(ListAnimals::class)
        ->searchTable('Himalaya')
        ->assertCanSeeTableRecords([$this->tashi])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala]);
});

it('searches animals on an embedded document attribute', function () {
    livewire(ListAnimals::class)
        ->searchTable('smoky')
        ->assertCanSeeTableRecords([$this->tashi])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala]);
});

it('searches a single column individually', function () {
    livewire(ListAnimals::class)
        ->searchTableColumns(['species.name' => 'leopard'])
        ->assertCanSeeTableRecords([$this->tashi])
        ->assertCanNotSeeTableRecords([$this->simba, $this->nala]);
});

it('treats literal percent and underscore characters in the search as characters, not wildcards', function () {
    $percent = Species::factory()->create(['name' => 'Lion 100%']);
    $kilos = Species::factory()->create(['name' => 'Lion 100 kilos']);
    $underscore = Species::factory()->create(['name' => 'Aard_wolf']);
    $joined = Species::factory()->create(['name' => 'Aardwolf']);
    Animal::factory()->for($percent)->create(['name' => 'Penny']);
    Animal::factory()->for($kilos)->create(['name' => 'Kilo']);
    Animal::factory()->for($underscore)->create(['name' => 'Wolfie']);
    Animal::factory()->for($joined)->create(['name' => 'Joiner']);

    livewire(ListAnimals::class)
        ->searchTable('100%')
        ->assertCanSeeTableRecords([$percent->animals->first()])
        ->assertCanNotSeeTableRecords([$kilos->animals->first()])
        ->searchTable('Aard_')
        ->assertCanSeeTableRecords([$underscore->animals->first()])
        ->assertCanNotSeeTableRecords([$joined->animals->first()]);
});

it('finds animals through global search on their own and related attributes', function () {
    $byName = AnimalResource::getGlobalSearchResults('Nala')->map->title;
    $bySpecies = AnimalResource::getGlobalSearchResults('leopard')->map->title;
    $byZone = AnimalResource::getGlobalSearchResults('Himalaya')->map->title;

    expect($byName->all())->toBe(['Nala'])
        ->and($bySpecies->all())->toBe(['Tashi'])
        ->and($byZone->all())->toBe(['Tashi']);
});
