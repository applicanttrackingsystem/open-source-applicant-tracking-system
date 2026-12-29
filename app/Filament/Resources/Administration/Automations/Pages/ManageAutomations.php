<?php

namespace App\Filament\Resources\Administration\Automations\Pages;

use App\Filament\Resources\Administration\Automations\AutomationsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAutomations extends ManageRecords
{
    protected static string $resource = AutomationsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
