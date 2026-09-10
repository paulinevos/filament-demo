<?php

namespace App\Filament\Resources\Enclosures\Pages;

use App\Filament\Resources\Enclosures\EnclosureResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEnclosure extends ViewRecord
{
    protected static string $resource = EnclosureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
