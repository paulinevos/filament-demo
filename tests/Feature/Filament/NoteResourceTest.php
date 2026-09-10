<?php

use App\Filament\Resources\Notes\Pages\CreateNote;
use App\Filament\Resources\Notes\Pages\EditNote;
use App\Filament\Resources\Notes\Pages\ListNotes;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Note;

beforeEach(function () {
    actingAsAdmin();
});

it('creates a note about an enclosure through the polymorphic select', function () {
    $enclosure = Enclosure::factory()->create(['name' => 'Komodo Isle']);

    livewire(CreateNote::class)
        ->fillForm([
            'noteable_type' => $enclosure->getMorphClass(),
            'noteable_id' => $enclosure->getKey(),
            'body' => 'Renovation runs until the end of the season.',
            'is_pinned' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $note = Note::query()->firstOrFail();

    expect($note->noteable->is($enclosure))->toBeTrue()
        ->and($note->is_pinned)->toBeTrue();
});

it('lists notes with the name of the subject they are about', function () {
    $animal = Animal::factory()->create(['name' => 'Ganesh']);
    $note = Note::factory()->create(['noteable_id' => $animal->getKey(), 'is_pinned' => false]);

    livewire(ListNotes::class)
        ->assertCanSeeTableRecords([$note])
        ->assertTableColumnStateSet('noteable.name', 'Ganesh', $note)
        ->filterTable('is_pinned', false)
        ->assertCanSeeTableRecords([$note]);
});

it('edits a note and keeps its subject', function () {
    $animal = Animal::factory()->create();
    $note = Note::factory()->create(['noteable_id' => $animal->getKey(), 'body' => 'Old']);

    livewire(EditNote::class, ['record' => $note->getRouteKey()])
        ->assertSchemaStateSet(['noteable_id' => $animal->getKey(), 'body' => 'Old'])
        ->fillForm(['body' => 'New'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($note->refresh()->body)->toBe('New')
        ->and($note->noteable->is($animal))->toBeTrue();
});
