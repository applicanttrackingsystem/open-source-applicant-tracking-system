<?php

namespace App\Filament\Resources\Administration\Users\Pages;

use App\Filament\Resources\Administration\Users\UsersResource;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UsersResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
