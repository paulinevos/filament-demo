<?php

namespace App\Filament\Resources\Notes\Schemas;

use App\Models\Animal;
use App\Models\Enclosure;
use App\Models\Keeper;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class NoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                MorphToSelect::make('noteable')
                    ->types([
                        Type::make(Animal::class)->titleAttribute('name'),
                        Type::make(Enclosure::class)->titleAttribute('name'),
                        Type::make(Keeper::class)->titleAttribute('name'),
                    ])
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_pinned'),
            ]);
    }
}
