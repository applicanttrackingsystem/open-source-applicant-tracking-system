<?php

namespace App\Filament\Resources\Administration\Pipelines\Pages;

use App\Filament\Resources\Administration\Pipelines\PipelinesResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePipelines extends ManageRecords
{
    protected static string $resource = PipelinesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
