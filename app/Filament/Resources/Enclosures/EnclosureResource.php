<?php

namespace App\Filament\Resources\Enclosures;

use App\Filament\Resources\Enclosures\Pages\CreateEnclosure;
use App\Filament\Resources\Enclosures\Pages\EditEnclosure;
use App\Filament\Resources\Enclosures\Pages\ListEnclosures;
use App\Filament\Resources\Enclosures\Pages\ViewEnclosure;
use App\Filament\Resources\Enclosures\RelationManagers\AnimalsRelationManager;
use App\Filament\Resources\Enclosures\RelationManagers\KeepersRelationManager;
use App\Filament\Resources\Enclosures\Schemas\EnclosureForm;
use App\Filament\Resources\Enclosures\Schemas\EnclosureInfolist;
use App\Filament\Resources\Enclosures\Tables\EnclosuresTable;
use App\Models\Enclosure;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EnclosureResource extends Resource
{
    protected static ?string $model = Enclosure::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return EnclosureForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EnclosureInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EnclosuresTable::configure($table);
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'zone.name'];
    }

    public static function getRelations(): array
    {
        return [
            KeepersRelationManager::class,
            AnimalsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnclosures::route('/'),
            'create' => CreateEnclosure::route('/create'),
            'view' => ViewEnclosure::route('/{record}'),
            'edit' => EditEnclosure::route('/{record}/edit'),
        ];
    }
}
