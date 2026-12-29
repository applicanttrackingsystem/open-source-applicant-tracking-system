<?php

namespace App\Filament\Resources\Administration\Archive\Jobs\Pages;

use App\Filament\Resources\Administration\Archive\Jobs\ArchivedJobsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageArchivedJobs extends ManageRecords
{
    protected static string $resource = ArchivedJobsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
