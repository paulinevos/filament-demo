<?php

namespace App\Filament\Resources\TicketSales\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TicketSaleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('ticket_type_id')
                    ->relationship('ticketType', 'name')
                    ->required(),
                TextInput::make('customer_name')
                    ->required(),
                TextInput::make('customer_email')
                    ->email(),
                DatePicker::make('visit_date'),
                TextInput::make('quantity')
                    ->required()
                    ->numeric()
                    ->default(1),
                Toggle::make('is_refunded')
                    ->required(),
            ]);
    }
}
