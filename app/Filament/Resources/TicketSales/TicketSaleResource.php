<?php

namespace App\Filament\Resources\TicketSales;

use App\Filament\Resources\TicketSales\Pages\CreateTicketSale;
use App\Filament\Resources\TicketSales\Pages\EditTicketSale;
use App\Filament\Resources\TicketSales\Pages\ListTicketSales;
use App\Filament\Resources\TicketSales\Schemas\TicketSaleForm;
use App\Filament\Resources\TicketSales\Tables\TicketSalesTable;
use App\Models\TicketSale;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TicketSaleResource extends Resource
{
    protected static ?string $model = TicketSale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'customer_name';

    public static function form(Schema $schema): Schema
    {
        return TicketSaleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TicketSalesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTicketSales::route('/'),
            'create' => CreateTicketSale::route('/create'),
            'edit' => EditTicketSale::route('/{record}/edit'),
        ];
    }
}
