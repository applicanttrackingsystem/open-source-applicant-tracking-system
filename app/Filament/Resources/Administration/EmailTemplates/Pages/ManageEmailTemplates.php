<?php

namespace App\Filament\Resources\Administration\EmailTemplates\Pages;

use App\Filament\Resources\Administration\EmailTemplates\EmailTemplatesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageEmailTemplates extends ManageRecords
{
    protected static string $resource = EmailTemplatesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
