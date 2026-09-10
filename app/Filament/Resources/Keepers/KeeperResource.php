<?php

namespace App\Filament\Resources\Keepers;

use App\Filament\Resources\Keepers\Pages\CreateKeeper;
use App\Filament\Resources\Keepers\Pages\EditKeeper;
use App\Filament\Resources\Keepers\Pages\ListKeepers;
use App\Filament\Resources\Keepers\RelationManagers\EnclosuresRelationManager;
use App\Filament\Resources\Keepers\Schemas\KeeperForm;
use App\Filament\Resources\Keepers\Tables\KeepersTable;
use App\Models\Keeper;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KeeperResource extends Resource
{
    protected static ?string $model = Keeper::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return KeeperForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KeepersTable::configure($table);
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'enclosures.name'];
    }

    public static function getRelations(): array
    {
        return [
            EnclosuresRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKeepers::route('/'),
            'create' => CreateKeeper::route('/create'),
            'edit' => EditKeeper::route('/{record}/edit'),
        ];
    }
}
