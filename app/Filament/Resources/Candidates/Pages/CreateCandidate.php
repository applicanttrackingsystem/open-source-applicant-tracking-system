<?php

namespace App\Filament\Resources\Candidates\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Schemas\CandidateForm;
use Filament\Resources\Pages\CreateRecord;

class CreateCandidate extends CreateRecord
{
    protected static string $resource = CandidateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CandidateForm::mutate($data);
    }

    protected function getRedirectUrl(): string
    {
        return CandidateResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
