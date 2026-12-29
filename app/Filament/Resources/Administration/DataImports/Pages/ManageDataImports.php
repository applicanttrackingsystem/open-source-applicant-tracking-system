<?php

namespace App\Filament\Resources\Administration\DataImports\Pages;

use App\Filament\Resources\Administration\DataImports\DataImportsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageDataImports extends ManageRecords
{
    protected static string $resource = DataImportsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
