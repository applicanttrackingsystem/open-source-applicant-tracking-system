<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use Filament\Resources\Pages\CreateRecord;

class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return OrganizationForm::mutate($data);
    }

    protected function getRedirectUrl(): string
    {
        return OrganizationResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
