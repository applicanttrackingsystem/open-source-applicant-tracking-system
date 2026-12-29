<?php

namespace App\Filament\Resources\Administration\Archive\Contacts\Pages;

use App\Filament\Resources\Administration\Archive\Contacts\ArchivedContactsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageArchivedContacts extends ManageRecords
{
    protected static string $resource = ArchivedContactsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
