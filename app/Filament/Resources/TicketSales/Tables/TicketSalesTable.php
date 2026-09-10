<?php

namespace App\Filament\Resources\TicketSales\Tables;

use App\Models\TicketSale;
use App\Support\Database\MongoDbGaps;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cursor pagination, date grouping with a grouped summary, and a bulk
 * action that updates the selected records through the table query.
 */
class TicketSalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->paginationMode(PaginationMode::Cursor)
            ->defaultSort('visit_date', 'desc')
            ->columns([
                TextColumn::make('ticketType.name')
                    ->label('Ticket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->searchable(),
                TextColumn::make('customer_email')
                    ->searchable(),
                TextColumn::make('visit_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable()
                    ->summarize(MongoDbGaps::enabledByDriverHooks([Sum::make('sum')])),
                IconColumn::make('is_refunded')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('ticketType')
                    ->relationship('ticketType', 'name')
                    ->preload(),
                Filter::make('visit_date')
                    ->schema([
                        DatePicker::make('visits_on'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['visits_on'] ?? null,
                        fn (Builder $query, string $date): Builder => $query->whereDate('visit_date', $date),
                    )),
            ])
            ->groups([
                Group::make('visit_date')
                    ->date()
                    ->collapsible(),
                Group::make('ticketType.name')
                    ->label('Ticket'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('refund')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => TicketSale::query()
                            ->whereKey($records->modelKeys())
                            ->update(['is_refunded' => true]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
