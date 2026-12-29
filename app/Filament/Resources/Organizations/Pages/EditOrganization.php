<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use Filament\Resources\Pages\EditRecord;

class EditOrganization extends EditRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return OrganizationForm::mutate($data, $this->getRecord());
    }
}
