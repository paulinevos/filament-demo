<?php

namespace App\Filament\Resources\Vets;

use App\Filament\Resources\Vets\Pages\ListVets;
use App\Filament\Resources\Vets\Tables\VetsTable;
use App\Models\Vet;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Vets reach the health checks of their animals through a has-many-through
 * relation.
 */
class VetResource extends Resource
{
    protected static ?string $model = Vet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return VetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVets::route('/'),
        ];
    }
}
