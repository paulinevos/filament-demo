<?php

namespace App\Filament\Resources\Enclosures\Pages;

use App\Filament\Resources\Enclosures\EnclosureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEnclosures extends ListRecords
{
    protected static string $resource = EnclosureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
