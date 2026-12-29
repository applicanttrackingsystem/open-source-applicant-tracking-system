<?php

namespace App\Filament\Resources\Administration\UserGroups\Pages;

use App\Filament\Resources\Administration\UserGroups\UserGroupsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageUserGroups extends ManageRecords
{
    protected static string $resource = UserGroupsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
