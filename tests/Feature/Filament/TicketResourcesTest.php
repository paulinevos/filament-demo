<?php

use App\Filament\Resources\TicketSales\Pages\ListTicketSales;
use App\Filament\Resources\TicketTypes\Pages\ListTicketTypes;
use App\Models\TicketSale;
use App\Models\TicketType;

beforeEach(function () {
    actingAsAdmin();

    $this->dayPass = TicketType::factory()->create(['name' => 'Day Pass', 'price' => 30, 'sort_order' => 1]);
    $this->season = TicketType::factory()->create(['name' => 'Season Pass', 'price' => 140, 'sort_order' => 2]);
    $this->vip = TicketType::factory()->create(['name' => 'VIP Tour', 'price' => 70, 'sort_order' => 3]);

    $this->earlySale = TicketSale::factory()->for($this->dayPass)->create(['visit_date' => '2026-09-01', 'quantity' => 4, 'is_refunded' => false]);
    $this->lateSale = TicketSale::factory()->for($this->dayPass)->create(['visit_date' => '2026-09-15', 'quantity' => 2, 'is_refunded' => false]);
    $this->seasonSale = TicketSale::factory()->for($this->season)->create(['visit_date' => '2026-09-15', 'quantity' => 1, 'is_refunded' => false]);
});

it('lists ticket types in their manual order and sorts by sold tickets', function () {
    skipUntilFilamentDriverHooks('orderByRelationAggregate');

    livewire(ListTicketTypes::class)
        ->assertCanSeeTableRecords([$this->dayPass, $this->season, $this->vip], inOrder: true)
        ->sortTable('sales_sum_quantity', 'desc')
        ->assertCanSeeTableRecords([$this->dayPass, $this->season, $this->vip], inOrder: true)
        ->assertTableColumnStateSet('sales_sum_quantity', 6, $this->dayPass);
})->group('mongodb-hook');

it('reorders ticket types by drag and drop', function () {
    skipOnMongoDb('reordering writes a SQL CASE expression through update()');

    livewire(ListTicketTypes::class)
        ->call('reorderTable', [$this->vip->getKey(), $this->dayPass->getKey(), $this->season->getKey()]);

    expect(TicketType::query()->orderBy('sort_order')->pluck('name')->all())
        ->toBe(['VIP Tour', 'Day Pass', 'Season Pass']);
})->group('mongodb-gap');

it('summarises ticket prices', function () {
    skipUntilFilamentDriverHooks('native summaries');

    livewire(ListTicketTypes::class)
        ->assertTableColumnSummarySet('price', 'sum', 240)
        ->assertTableColumnSummarySet('price', 'average', 80);
})->group('mongodb-hook');

it('paginates ticket sales with a cursor and sorts by the ticket name', function () {
    skipUntilFilamentDriverHooks('orderByRelation');

    livewire(ListTicketSales::class)
        ->assertOk()
        ->sortTable('ticketType.name', 'desc')
        ->assertCanSeeTableRecords([$this->seasonSale, $this->lateSale, $this->earlySale], inOrder: true);
})->group('mongodb-hook');

it('filters ticket sales by visit date and by ticket type', function () {
    livewire(ListTicketSales::class)
        ->filterTable('visit_date', ['visits_on' => '2026-09-15'])
        ->assertCanSeeTableRecords([$this->lateSale, $this->seasonSale])
        ->assertCanNotSeeTableRecords([$this->earlySale])
        ->resetTableFilters()
        ->filterTable('ticketType', $this->season->getKey())
        ->assertCanSeeTableRecords([$this->seasonSale])
        ->assertCanNotSeeTableRecords([$this->earlySale, $this->lateSale]);
});

it('groups ticket sales by visit date and by ticket', function () {
    skipUntilFilamentDriverHooks('orderByRelation');

    livewire(ListTicketSales::class)
        ->set('tableGrouping', 'visit_date')
        ->assertOk()
        ->assertCanSeeTableRecords([$this->earlySale, $this->lateSale, $this->seasonSale])
        ->set('tableGrouping', 'ticketType.name')
        ->assertOk()
        ->assertSee('Season Pass');
})->group('mongodb-hook');

it('summarises quantities per visit date group', function () {
    skipUntilFilamentDriverHooks('native summaries');

    livewire(ListTicketSales::class)
        ->set('tableGrouping', 'visit_date')
        ->assertTableColumnSummarySet('quantity', 'sum', 7);
})->group('mongodb-hook');

it('refunds the selected ticket sales in bulk', function () {
    livewire(ListTicketSales::class)
        ->callTableBulkAction('refund', [$this->earlySale, $this->lateSale])
        ->assertHasNoTableBulkActionErrors();

    expect(TicketSale::query()->where('is_refunded', true)->count())->toBe(2)
        ->and($this->seasonSale->refresh()->is_refunded)->toBeFalse();
});
