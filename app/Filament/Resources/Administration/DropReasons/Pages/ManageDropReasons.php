<?php

namespace App\Filament\Resources\Administration\DropReasons\Pages;

use App\Filament\Resources\Administration\DropReasons\DropReasonsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageDropReasons extends ManageRecords
{
    protected static string $resource = DropReasonsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
