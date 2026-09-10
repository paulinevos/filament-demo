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
 * Vets are stored on SQLite and reach the zoo domain through a hybrid
 * relation, which is what makes this resource a hybrid use case on MongoDB.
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
