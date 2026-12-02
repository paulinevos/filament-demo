<?php

namespace App\Filament\Exports;

use App\Models\Animal;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class AnimalExporter extends Exporter
{
    protected static ?string $model = Animal::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID'),
            ExportColumn::make('name'),
            ExportColumn::make('species.name'),
            ExportColumn::make('enclosure.name'),
            ExportColumn::make('enclosure.zone.name')
                ->label('Zone'),
            ExportColumn::make('health_checks_count')
                ->label('Health checks')
                ->counts('healthChecks'),
            ExportColumn::make('birth_date'),
            ExportColumn::make('sex'),
            ExportColumn::make('weight_kg'),
            ExportColumn::make('health_status'),
            ExportColumn::make('special_needs'),
            ExportColumn::make('is_hand_reared'),
            ExportColumn::make('traits')
                ->listAsJson(),
            ExportColumn::make('tags'),
            ExportColumn::make('created_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your animal export has completed and '.Str::of('row')->counted($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Str::of('row')->counted($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
