<?php

namespace App\Filament\Resources\Administration\Webhooks\Pages;

use App\Filament\Resources\Administration\Webhooks\WebhooksResource;
use Filament\Resources\Pages\ManageRecords;

class ManageWebhooks extends ManageRecords
{
    protected static string $resource = WebhooksResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
