<?php

namespace App\Filament\Resources\Species\Schemas;

use App\Models\Species;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SpeciesInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Species')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('scientific_name'),
                        TextEntry::make('family'),
                        ImageEntry::make('image')
                            ->state(fn (Species $record): ?string => $record->imageUrl()),
                        TextEntry::make('conservation_status')
                            ->badge(),
                        TextEntry::make('diet')
                            ->badge(),
                        TextEntry::make('average_lifespan_years')
                            ->numeric(),
                        TextEntry::make('animals_count')
                            ->label('Animals')
                            ->state(fn ($record): int => $record->animals()->count()),
                    ]),
                Section::make('Animals')
                    ->schema([
                        RepeatableEntry::make('animals')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('enclosure.name'),
                                TextEntry::make('health_status')
                                    ->badge(),
                            ]),
                    ]),
            ]);
    }
}
