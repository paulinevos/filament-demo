<?php

namespace App\Filament\Resources\Enclosures\Schemas;

use App\Enums\HabitatType;
use App\Filament\Resources\Keepers\Tables\KeepersTable;
use App\Support\Database\MongoDbGaps;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ModalTableSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

/**
 * The keepers relationship is offered through four different BelongsToMany
 * form components so each pivot write path and the unattached-records query
 * can be tested.
 */
class EnclosureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enclosure')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('zone_id')
                            ->relationship('zone', 'name')
                            ->preload(),
                        Select::make('habitat_type')
                            ->options(HabitatType::class)
                            ->required(),
                        TextInput::make('size_sqm')
                            ->required()
                            ->numeric(),
                        TextInput::make('max_capacity')
                            ->required()
                            ->numeric(),
                        Toggle::make('is_open')
                            ->required(),
                    ]),
                Tabs::make('Keepers')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Select')
                            ->schema([
                                Select::make('keepers')
                                    ->relationship('keepers', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                            ]),
                        Tab::make('Checkbox list')
                            ->schema([
                                CheckboxList::make('keepers')
                                    ->relationship('keepers', 'name')
                                    ->columns(2),
                            ]),
                        Tab::make('Table select')
                            ->schema([
                                TableSelect::make('keepers')
                                    ->relationship('keepers')
                                    ->tableConfiguration(KeepersTable::class)
                                    ->ignoreRelatedRecords(MongoDbGaps::supportedByDriverHooks())
                                    ->multiple(),
                            ]),
                        Tab::make('Modal table select')
                            ->schema([
                                ModalTableSelect::make('keepers')
                                    ->relationship('keepers', 'name')
                                    ->tableConfiguration(KeepersTable::class)
                                    ->multiple(),
                            ]),
                    ]),
            ]);
    }
}
