<?php

namespace App\Filament\Resources\Administration\Gdpr\Pages;

use App\Filament\Resources\Administration\Gdpr\GdprTrackingResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGdprTracking extends ManageRecords
{
    protected static string $resource = GdprTrackingResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
