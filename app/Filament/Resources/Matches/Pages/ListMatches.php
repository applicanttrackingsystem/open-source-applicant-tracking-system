<?php

namespace App\Filament\Resources\Matches\Pages;

use App\Filament\Resources\Matches\JobMatchResource;
use Filament\Resources\Pages\ListRecords;

class ListMatches extends ListRecords
{
    protected static string $resource = JobMatchResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
