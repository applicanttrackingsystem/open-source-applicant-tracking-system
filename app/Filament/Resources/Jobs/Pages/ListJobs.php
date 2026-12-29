<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ViewSwitch;
use Filament\Resources\Pages\ListRecords;

class ListJobs extends ListRecords
{
    protected static string $resource = JobResource::class;

    public function getBreadcrumbs(): array
    {
        return ViewSwitch::actions(JobResource::class, 'index');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
