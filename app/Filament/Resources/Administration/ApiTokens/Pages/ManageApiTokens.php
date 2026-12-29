<?php

namespace App\Filament\Resources\Administration\ApiTokens\Pages;

use App\Filament\Resources\Administration\ApiTokens\ApiTokensResource;
use Filament\Resources\Pages\ManageRecords;

class ManageApiTokens extends ManageRecords
{
    protected static string $resource = ApiTokensResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
