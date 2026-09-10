<?php

namespace App\Filament\Resources\Enclosures\Pages;

use App\Filament\Resources\Enclosures\EnclosureResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEnclosure extends EditRecord
{
    protected static string $resource = EnclosureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
