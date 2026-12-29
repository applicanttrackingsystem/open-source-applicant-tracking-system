<?php

namespace App\Filament\Resources\Administration\EmailIntegrations\Pages;

use App\Filament\Resources\Administration\EmailIntegrations\EmailIntegrationsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageEmailIntegrations extends ManageRecords
{
    protected static string $resource = EmailIntegrationsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
