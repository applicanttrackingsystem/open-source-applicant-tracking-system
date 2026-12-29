<?php

namespace App\Filament\Resources\Administration\Archive\Candidates\Pages;

use App\Filament\Resources\Administration\Archive\Candidates\ArchivedCandidatesResource;
use Filament\Resources\Pages\ManageRecords;

class ManageArchivedCandidates extends ManageRecords
{
    protected static string $resource = ArchivedCandidatesResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
