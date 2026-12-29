<?php

namespace App\Filament\Resources\Administration\OrganizationStages\Pages;

use App\Filament\Resources\Administration\OrganizationStages\OrganizationStagesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageOrganizationStages extends ManageRecords
{
    protected static string $resource = OrganizationStagesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
