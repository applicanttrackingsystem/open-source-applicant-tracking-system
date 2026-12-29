<?php

namespace App\Filament\Resources\Administration\Tags\Pages;

use App\Filament\Resources\Administration\Tags\TagsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageTags extends ManageRecords
{
    protected static string $resource = TagsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
