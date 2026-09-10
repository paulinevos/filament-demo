<?php

namespace App\Filament\Resources\TicketTypes\Tables;

use App\Support\Database\MongoDbGaps;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;

/**
 * Reorderable table: drag-and-drop writes the `sort_order` column with a
 * single SQL CASE expression, which is a known MongoDB gap.
 */
class TicketTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->searchable(),
                TextColumn::make('price')
                    ->money()
                    ->sortable()
                    ->summarize(MongoDbGaps::enabledByDriverHooks([
                        Sum::make('sum')->money()->using(self::sumAsNumber(...)),
                        Average::make('average')->money()->using(self::averageAsNumber(...)),
                    ])),
                TextColumn::make('sales_count')
                    ->label('Sales')
                    ->counts('sales')
                    ->sortable(),
                TextColumn::make('sales_sum_quantity')
                    ->label('Tickets sold')
                    ->sum('sales', 'quantity')
                    ->sortable(),
                TextColumn::make('validity_days')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * laravel-mongodb aggregates a decimal cast into a Decimal128, while the
     * summarizers expect a PHP number.
     */
    private static function sumAsNumber(Builder $query, string $attribute): ?float
    {
        return self::asNumber($query->sum($attribute));
    }

    private static function averageAsNumber(Builder $query, string $attribute): ?float
    {
        return self::asNumber($query->avg($attribute));
    }

    private static function asNumber(mixed $aggregate): ?float
    {
        if ($aggregate === null) {
            return null;
        }

        return (float) (string) $aggregate;
    }
}
