<?php

namespace App\Filament\Resources\Animals\Tables;

use App\Enums\HealthStatus;
use App\Filament\Exports\AnimalExporter;
use App\Models\Animal;
use App\Support\Database\MongoDbGaps;
use App\Support\Database\ZooModelAlias;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Forms\Components\TagsInput;
use Filament\QueryBuilder\Constraints\BooleanConstraint;
use Filament\QueryBuilder\Constraints\DateConstraint;
use Filament\QueryBuilder\Constraints\NumberConstraint;
use Filament\QueryBuilder\Constraints\RelationshipConstraint;
use Filament\QueryBuilder\Constraints\RelationshipConstraint\Operators\IsRelatedToOperator;
use Filament\QueryBuilder\Constraints\SelectConstraint;
use Filament\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Range;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Values;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The animals table deliberately touches every query feature that differs
 * between SQL and MongoDB: relationship and nested-relationship sorting,
 * aggregate columns over referenced (health checks) and embedded (feedings)
 * relations, embedded-document columns, summaries, grouping, reordering and
 * every kind of filter.
 */
class AnimalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters(self::filters())
            ->groups(self::groups())
            ->defaultSort('name')
            ->reorderable('sort_order')
            ->searchable(['name', 'species.name'])
            ->paginated([10, 25, 50, 'all'])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ExportBulkAction::make()->exporter(AnimalExporter::class),
                ]),
            ]);
    }

    /**
     * @return array<int, Column>
     */
    private static function columns(): array
    {
        return [
            ImageColumn::make('species.image')
                ->label('')
                ->state(fn (Animal $record): ?string => $record->species?->imageUrl())
                ->circular(),
            TextColumn::make('name')
                ->searchable()
                ->sortable()
                ->summarize(MongoDbGaps::enabledByDriverHooks([Count::make('count')])),
            TextColumn::make('species.name')
                ->searchable(isIndividual: true)
                ->sortable(),
            TextColumn::make('enclosure.name')
                ->searchable()
                ->sortable(),
            TextColumn::make('enclosure.zone.name')
                ->label('Zone')
                ->searchable()
                ->sortable(),
            TextColumn::make('traits.colour')
                ->label('Colour')
                ->searchable()
                ->sortable(),
            TextColumn::make('tags')
                ->badge(),
            TextColumn::make('health_checks_count')
                ->label('Checks')
                ->counts('healthChecks')
                ->sortable(),
            TextColumn::make('recent_checks_count')
                ->label('Checks this year')
                ->counts([
                    'healthChecks as recent_checks_count' => fn (Builder $query) => $query->where('checked_at', '>=', now()->subYear()),
                ])
                ->sortable(),
            TextColumn::make('health_checks_max_weight_kg')
                ->label('Heaviest check')
                ->max('healthChecks', 'weight_kg')
                ->numeric()
                ->sortable(),
            TextColumn::make('feedings_count')
                ->label('Feedings')
                ->counts('feedings')
                ->sortable(),
            TextColumn::make('recent_feedings_count')
                ->label('Feedings this month')
                ->counts([
                    'feedings as recent_feedings_count' => fn (Builder $query) => $query->where('fed_at', '>=', now()->subMonth()),
                ])
                ->sortable(),
            TextColumn::make('feedings_max_portion_kg')
                ->label('Largest portion')
                ->max('feedings', 'portion_kg')
                ->numeric()
                ->sortable(),
            TextColumn::make('birth_date')
                ->date()
                ->sortable(),
            TextColumn::make('sex')
                ->badge()
                ->searchable()
                ->summarize(MongoDbGaps::enabledByDriverHooks([Values::make('values')])),
            TextColumn::make('weight_kg')
                ->numeric()
                ->sortable()
                ->summarize(MongoDbGaps::enabledByDriverHooks([
                    Sum::make('sum'),
                    Average::make('average'),
                    Range::make('range'),
                ])),
            TextColumn::make('health_status')
                ->badge()
                ->searchable(),
            IconColumn::make('is_hand_reared')
                ->boolean(),
            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    private static function filters(): array
    {
        return [
            SelectFilter::make('species')
                ->relationship('species', 'name')
                ->searchable()
                ->preload()
                ->multiple(),
            TernaryFilter::make('enclosure_id')
                ->label('Housed')
                ->nullable(),
            TernaryFilter::make('is_hand_reared'),
            Filter::make('tags')
                ->schema([
                    TagsInput::make('tags'),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query->when(
                    $data['tags'] ?? null,
                    fn (Builder $query, array $tags): Builder => self::whereHasAllTags($query, $tags),
                )),
            QueryBuilder::make()
                ->constraints([
                    TextConstraint::make('name'),
                    TextConstraint::make('species.name'),
                    BooleanConstraint::make('is_hand_reared'),
                    DateConstraint::make('birth_date'),
                    NumberConstraint::make('weight_kg'),
                    NumberConstraint::make('healthChecks.weight_kg')
                        ->label('Health check weight'),
                    RelationshipConstraint::make('healthChecks'),
                    NumberConstraint::make('feedings.portion_kg')
                        ->label('Feeding portion'),
                    RelationshipConstraint::make('feedings'),
                    RelationshipConstraint::make('species')
                        ->selectable(
                            IsRelatedToOperator::make()
                                ->titleAttribute('name')
                                ->searchable()
                                ->multiple(),
                        ),
                    SelectConstraint::make('health_status')
                        ->options(HealthStatus::class),
                ]),
        ];
    }

    /**
     * MongoDB stores tags as a native array, so "contains all" is the `all`
     * operator instead of a JSON function.
     *
     * @param  array<int, string>  $tags
     */
    private static function whereHasAllTags(Builder $query, array $tags): Builder
    {
        if (ZooModelAlias::usesMongoDb()) {
            return $query->where('tags', 'all', $tags);
        }

        return $query->whereJsonContains('tags', $tags);
    }

    /**
     * @return array<int, Group>
     */
    private static function groups(): array
    {
        return [
            Group::make('species.name')
                ->collapsible(),
            Group::make('health_status'),
            Group::make('birth_date')
                ->date(),
            Group::make('enclosure.zone.name')
                ->label('Zone'),
        ];
    }
}
