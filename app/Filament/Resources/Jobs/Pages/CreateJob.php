<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use App\Models\JobTemplate;
use Filament\Resources\Pages\CreateRecord;

class CreateJob extends CreateRecord
{
    protected static string $resource = JobResource::class;

    public function mount(): void
    {
        parent::mount();

        $template = JobTemplate::query()->find((int) request()->query('template'));

        if ($template) {
            $this->form->fill([...($template->template_json ?? []), 'position_name' => $template->template_json['position_name'] ?? $template->name]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return JobForm::mutate($data);
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->team()->syncWithoutDetaching(array_filter([$this->getRecord()->owner_id]));
    }

    protected function getRedirectUrl(): string
    {
        return JobResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
