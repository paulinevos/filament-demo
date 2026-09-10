<?php

namespace App\Filament\Imports;

use App\Models\Animal;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

class AnimalImporter extends Importer
{
    protected static ?string $model = Animal::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('species')
                ->requiredMapping()
                ->relationship(resolveUsing: 'scientific_name')
                ->rules(['required']),
            ImportColumn::make('enclosure')
                ->relationship(resolveUsing: 'name'),
            ImportColumn::make('birth_date')
                ->rules(['date']),
            ImportColumn::make('sex')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('weight_kg')
                ->numeric(decimalPlaces: 2)
                ->rules(['numeric']),
            ImportColumn::make('health_status')
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('special_needs'),
            ImportColumn::make('is_hand_reared')
                ->boolean()
                ->rules(['boolean']),
            ImportColumn::make('tags')
                ->array(','),
        ];
    }

    public function resolveRecord(): Animal
    {
        return new Animal;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your animal import has completed and '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to import.';
        }

        return $body;
    }
}
