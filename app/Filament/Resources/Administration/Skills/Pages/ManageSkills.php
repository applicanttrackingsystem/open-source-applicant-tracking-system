<?php

namespace App\Filament\Resources\Administration\Skills\Pages;

use App\Filament\Resources\Administration\Skills\SkillsResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSkills extends ManageRecords
{
    protected static string $resource = SkillsResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
