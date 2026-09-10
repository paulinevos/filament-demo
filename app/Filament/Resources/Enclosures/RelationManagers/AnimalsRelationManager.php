<?php

namespace App\Filament\Resources\Enclosures\RelationManagers;

use App\Models\Animal;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * HasMany relation manager limited to associate and dissociate, so moving
 * an animal between enclosures is a pure foreign-key update.
 */
class AnimalsRelationManager extends RelationManager
{
    protected static string $relationship = 'animals';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('species.image')
                    ->label('')
                    ->state(fn (Animal $record): ?string => $record->species?->imageUrl())
                    ->circular(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('species.name')
                    ->sortable(),
                TextColumn::make('health_status')
                    ->badge(),
            ])
            ->headerActions([
                AssociateAction::make()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DissociateAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                ]),
            ]);
    }
}
