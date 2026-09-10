<?php

namespace App\Filament\Resources\Species\Schemas;

use App\Enums\ConservationStatus;
use App\Enums\Diet;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpeciesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('scientific_name')
                    ->required(),
                TextInput::make('family')
                    ->required(),
                FileUpload::make('image')
                    ->image(),
                Select::make('conservation_status')
                    ->options(ConservationStatus::class)
                    ->required(),
                Select::make('diet')
                    ->options(Diet::class)
                    ->required(),
                TextInput::make('average_lifespan_years')
                    ->required()
                    ->numeric(),
            ]);
    }
}
