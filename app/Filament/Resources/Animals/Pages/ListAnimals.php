<?php

namespace App\Filament\Resources\Animals\Pages;

use App\Filament\Exports\AnimalExporter;
use App\Filament\Imports\AnimalImporter;
use App\Filament\Resources\Animals\AnimalResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListAnimals extends ListRecords
{
    protected static string $resource = AnimalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportAction::make()
                ->importer(AnimalImporter::class),
            ExportAction::make()
                ->exporter(AnimalExporter::class),
        ];
    }
}
