<?php

namespace App\Filament\Resources\Animals\Schemas;

use App\Enums\AnimalSex;
use App\Enums\HealthStatus;
use App\Models\Species;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AnimalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Animal')
                    ->columns(2)
                    ->schema([
                        ImageEntry::make('species_image')
                            ->hiddenLabel()
                            ->state(fn (Get $get): ?string => Species::query()->whereKey($get('species_id'))->first()?->imageUrl())
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('species_id')
                            ->relationship('species', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        Select::make('enclosure_id')
                            ->relationship('enclosure', 'name')
                            ->searchable()
                            ->preload(),
                        DatePicker::make('birth_date'),
                        Select::make('sex')
                            ->options(AnimalSex::class)
                            ->required(),
                        TextInput::make('weight_kg')
                            ->numeric(),
                        Select::make('health_status')
                            ->options(HealthStatus::class)
                            ->default(HealthStatus::Healthy->value)
                            ->required(),
                        Toggle::make('is_hand_reared')
                            ->required(),
                        Textarea::make('special_needs')
                            ->columnSpanFull(),
                    ]),
                Section::make('Traits')
                    ->columns(2)
                    ->schema([
                        KeyValue::make('traits')
                            ->keyLabel('Trait')
                            ->valueLabel('Value'),
                        TagsInput::make('tags'),
                    ]),
                Section::make('Health checks')
                    ->schema([
                        Repeater::make('healthChecks')
                            ->relationship()
                            ->orderColumn('sort')
                            ->columns(3)
                            ->schema([
                                DatePicker::make('checked_at')
                                    ->required(),
                                TextInput::make('weight_kg')
                                    ->numeric(),
                                TextInput::make('temperature_c')
                                    ->numeric(),
                                Textarea::make('notes')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
