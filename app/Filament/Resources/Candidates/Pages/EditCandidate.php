<?php

namespace App\Filament\Resources\Candidates\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Schemas\CandidateForm;
use Filament\Resources\Pages\EditRecord;

class EditCandidate extends EditRecord
{
    protected static string $resource = CandidateResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CandidateForm::mutate($data, $this->getRecord());
    }

    protected function getRedirectUrl(): string
    {
        return CandidateResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
