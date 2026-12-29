<?php

namespace App\Filament\Resources\Administration\CustomFields\Pages;

use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCustomFields extends ManageRecords
{
    protected static string $resource = CustomFieldsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
