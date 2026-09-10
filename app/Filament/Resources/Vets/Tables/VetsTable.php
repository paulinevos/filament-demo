<?php

namespace App\Filament\Resources\Vets\Tables;

use App\Models\Vet;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('health_checks_total')
                    ->label('Health checks')
                    ->state(fn (Vet $vet): int => $vet->healthChecks()->count()),
            ])
            ->filters([
                Filter::make('has_health_checks')
                    ->label('Has performed health checks')
                    ->query(fn (Builder $query): Builder => $query->has('healthChecks')),
            ]);
    }
}
