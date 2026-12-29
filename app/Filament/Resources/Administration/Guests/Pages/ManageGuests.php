<?php

namespace App\Filament\Resources\Administration\Guests\Pages;

use App\Filament\Resources\Administration\Guests\GuestsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGuests extends ManageRecords
{
    protected static string $resource = GuestsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
