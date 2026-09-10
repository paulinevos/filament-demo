<?php

namespace App\Filament\Resources\Keepers\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KeeperForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Keeper')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->tel(),
                        TextInput::make('title')
                            ->required(),
                        DatePicker::make('hired_at'),
                    ]),
                Section::make('Enclosures')
                    ->schema([
                        CheckboxList::make('enclosures')
                            ->relationship('enclosures', 'name')
                            ->columns(2),
                    ]),
            ]);
    }
}
