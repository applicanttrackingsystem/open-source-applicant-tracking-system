<?php

namespace App\Filament\Resources\Administration\Archive\Organizations\Pages;

use App\Filament\Resources\Administration\Archive\Organizations\ArchivedOrganizationsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageArchivedOrganizations extends ManageRecords
{
    protected static string $resource = ArchivedOrganizationsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
