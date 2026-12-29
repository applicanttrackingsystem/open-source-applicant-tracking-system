<?php

namespace App\Filament\Resources\Administration\Roles\Pages;

use App\Filament\Resources\Administration\Roles\RolesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRoles extends ManageRecords
{
    protected static string $resource = RolesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
