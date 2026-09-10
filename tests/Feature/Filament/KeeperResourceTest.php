<?php

use App\Filament\Resources\Keepers\Pages\EditKeeper;
use App\Filament\Resources\Keepers\Pages\ListKeepers;
use App\Models\Enclosure;
use App\Models\Keeper;

beforeEach(function () {
    actingAsAdmin();

    $this->ada = Keeper::factory()->create(['name' => 'Ada Obi', 'phone' => '+15550101']);
    $this->liam = Keeper::factory()->create(['name' => 'Liam Cheng', 'phone' => '+15550102']);
    $this->plains = Enclosure::factory()->create(['name' => 'Serengeti Plains']);
    $this->cove = Enclosure::factory()->create(['name' => 'Penguin Cove']);

    $this->ada->enclosures()->attach([$this->plains->getKey(), $this->cove->getKey()]);
    $this->liam->enclosures()->attach($this->plains);
});

it('searches keepers by the name of an enclosure they are assigned to', function () {
    livewire(ListKeepers::class)
        ->searchTable('penguin')
        ->assertCanSeeTableRecords([$this->ada])
        ->assertCanNotSeeTableRecords([$this->liam]);
});

it('sorts keepers by the number of enclosures they look after', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListKeepers::class)
        ->sortTable('enclosures_count', 'desc')
        ->assertCanSeeTableRecords([$this->ada, $this->liam], inOrder: true)
        ->assertTableColumnStateSet('enclosures_count', 2, $this->ada);
})->group('mongodb-hook');

it('syncs enclosures from the checkbox list on the edit form', function () {
    skipUntilFilamentDriverHooks('RelationshipJoiner::prepareQueryForNoConstraints without pivot join');

    livewire(EditKeeper::class, ['record' => $this->liam->getRouteKey()])
        ->assertSchemaStateSet(['enclosures' => [$this->plains->getKey()]])
        ->fillForm(['enclosures' => [$this->cove->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->liam->enclosures()->pluck('name')->all())->toBe(['Penguin Cove']);
})->group('mongodb-hook');

it('rejects a duplicate keeper email address', function () {
    livewire(EditKeeper::class, ['record' => $this->liam->getRouteKey()])
        ->fillForm(['email' => $this->ada->email])
        ->call('save')
        ->assertHasFormErrors(['email' => 'unique']);
});
