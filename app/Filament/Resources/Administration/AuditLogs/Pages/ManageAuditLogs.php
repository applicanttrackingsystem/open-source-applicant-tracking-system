<?php

namespace App\Filament\Resources\Administration\AuditLogs\Pages;

use App\Filament\Resources\Administration\AuditLogs\AuditLogsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAuditLogs extends ManageRecords
{
    protected static string $resource = AuditLogsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
