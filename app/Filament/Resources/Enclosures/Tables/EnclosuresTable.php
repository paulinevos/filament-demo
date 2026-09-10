<?php

namespace App\Filament\Resources\Enclosures\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class EnclosuresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('zone.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('habitat_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('keepers_count')
                    ->label('Keepers')
                    ->counts('keepers')
                    ->sortable(),
                TextColumn::make('animals_count')
                    ->label('Animals')
                    ->counts('animals')
                    ->sortable(),
                TextColumn::make('animals_sum_weight_kg')
                    ->label('Total weight')
                    ->sum('animals', 'weight_kg')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('size_sqm')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('max_capacity')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_open')
                    ->boolean(),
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
                SelectFilter::make('zone')
                    ->relationship('zone', 'name')
                    ->preload(),
                TernaryFilter::make('is_open'),
            ])
            ->groups([
                Group::make('zone.name')
                    ->collapsible(),
                Group::make('habitat_type'),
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
