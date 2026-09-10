<?php

namespace App\Filament\Resources\TicketSales\Pages;

use App\Filament\Resources\TicketSales\TicketSaleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTicketSale extends EditRecord
{
    protected static string $resource = TicketSaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
