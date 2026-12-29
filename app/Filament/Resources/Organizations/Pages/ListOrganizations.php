<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Support\ViewSwitch;
use App\Support\Terminology;
use Filament\Resources\Pages\ListRecords;

class ListOrganizations extends ListRecords
{
    protected static string $resource = OrganizationResource::class;

    public function getTitle(): string
    {
        return Terminology::organizations();
    }

    public function getBreadcrumbs(): array
    {
        return Terminology::isAgency() ? ViewSwitch::actions(OrganizationResource::class, 'index') : [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
