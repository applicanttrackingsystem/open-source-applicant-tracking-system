<?php

namespace App\Filament\Resources\Administration\Industries\Pages;

use App\Filament\Resources\Administration\Industries\IndustriesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageIndustries extends ManageRecords
{
    protected static string $resource = IndustriesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
