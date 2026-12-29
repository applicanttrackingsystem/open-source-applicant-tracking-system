<?php

namespace App\Filament\Resources\Administration\ActivityLogs\Pages;

use App\Filament\Resources\Administration\ActivityLogs\ActivityLogsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageActivityLogs extends ManageRecords
{
    protected static string $resource = ActivityLogsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
