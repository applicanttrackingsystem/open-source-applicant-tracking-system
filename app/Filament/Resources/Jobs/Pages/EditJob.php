<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use Filament\Resources\Pages\EditRecord;

class EditJob extends EditRecord
{
    protected static string $resource = JobResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return JobForm::mutate($data, $this->getRecord());
    }

    protected function getRedirectUrl(): string
    {
        return JobResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
