<?php

namespace App\Filament\Resources\Enclosures\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EnclosureInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('habitat_type')
                    ->badge(),
                TextEntry::make('size_sqm')
                    ->numeric(),
                TextEntry::make('max_capacity')
                    ->numeric(),
                IconEntry::make('is_open')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
