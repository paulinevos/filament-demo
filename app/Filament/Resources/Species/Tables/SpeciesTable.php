<?php

namespace App\Filament\Resources\Species\Tables;

use App\Models\Species;
use App\Support\Database\MongoDbGaps;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\QueryBuilder\Constraints\NumberConstraint;
use Filament\QueryBuilder\Constraints\RelationshipConstraint;
use Filament\QueryBuilder\Constraints\RelationshipConstraint\Operators\IsRelatedToOperator;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Table;

/**
 * Exercises every relationship aggregate function as a sortable column, plus
 * aggregate and relationship filters through the query builder.
 */
class SpeciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scientific_name')
                    ->searchable(),
                TextColumn::make('family')
                    ->searchable(),
                ImageColumn::make('image')
                    ->state(fn (Species $record): ?string => $record->imageUrl())
                    ->circular(),
                TextColumn::make('animals_count')
                    ->label('Animals')
                    ->counts('animals')
                    ->sortable(),
                IconColumn::make('animals_exists')
                    ->label('Kept here')
                    ->exists('animals')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('animals_avg_weight_kg')
                    ->label('Avg weight')
                    ->avg('animals', 'weight_kg')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('animals_sum_weight_kg')
                    ->label('Total weight')
                    ->sum('animals', 'weight_kg')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('animals_min_weight_kg')
                    ->label('Lightest')
                    ->min('animals', 'weight_kg')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('animals_max_weight_kg')
                    ->label('Heaviest')
                    ->max('animals', 'weight_kg')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('health_checks_count')
                    ->label('Health checks')
                    ->sortable(),
                TextColumn::make('conservation_status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('diet')
                    ->badge()
                    ->searchable(),
                TextColumn::make('average_lifespan_years')
                    ->numeric()
                    ->sortable()
                    ->summarize(MongoDbGaps::enabledByDriverHooks([Average::make('average')])),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                QueryBuilder::make()
                    ->constraints([
                        NumberConstraint::make('animals.weight_kg')
                            ->label('Animal weight'),
                        RelationshipConstraint::make('animals')
                            ->selectable(
                                IsRelatedToOperator::make()
                                    ->titleAttribute('name')
                                    ->searchable()
                                    ->multiple(),
                            ),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
