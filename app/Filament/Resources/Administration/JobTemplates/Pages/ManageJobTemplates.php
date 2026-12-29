<?php

namespace App\Filament\Resources\Administration\JobTemplates\Pages;

use App\Filament\Resources\Administration\JobTemplates\JobTemplatesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageJobTemplates extends ManageRecords
{
    protected static string $resource = JobTemplatesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
