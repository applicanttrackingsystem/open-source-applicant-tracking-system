<?php

namespace App\Filament\Resources\JobRequisitions\Pages;

use App\Filament\Resources\JobRequisitions\JobRequisitionResource;
use Filament\Resources\Pages\ManageRecords;

class ManageJobRequisitions extends ManageRecords
{
    protected static string $resource = JobRequisitionResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
