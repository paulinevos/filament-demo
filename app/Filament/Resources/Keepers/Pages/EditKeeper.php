<?php

namespace App\Filament\Resources\Keepers\Pages;

use App\Filament\Resources\Keepers\KeeperResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKeeper extends EditRecord
{
    protected static string $resource = KeeperResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
