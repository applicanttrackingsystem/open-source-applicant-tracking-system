<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration\Customization\CreationFormPage;
use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Resources\Administration\DropReasons\DropReasonsResource;
use App\Filament\Resources\Administration\Industries\IndustriesResource;
use App\Filament\Resources\Administration\JobTemplates\JobTemplatesResource;
use App\Filament\Resources\Administration\Pipelines\PipelinesResource;
use App\Filament\Resources\Administration\Tags\TagsResource;
use App\Filament\Support\AdministrationOnly;

class JobsSection extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Jobs';

    protected static ?string $slug = 'administration/customization/jobs';

    protected function intro(): string
    {
        return 'Shape job records and their pipeline.';
    }

    protected function links(): array
    {
        return [
            ['Custom fields', 'Extra fields on jobs.', 'heroicon-o-rectangle-stack', CustomFieldsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'job']]])],
            ['Creation form', 'Hide optional fields on the new-job form.', 'heroicon-o-document-text', CreationFormPage::getUrl(['entity' => 'jobs'])],
            ['Job pipelines', 'Stages a candidate moves through.', 'heroicon-o-arrow-path', PipelinesResource::getUrl()],
            ['Drop reasons', 'Why a candidate leaves a job.', 'heroicon-o-x-circle', DropReasonsResource::getUrl()],
            ['Tags', 'Labels you can put on jobs.', 'heroicon-o-tag', TagsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'job']]])],
            ['Industries', 'Industries available on jobs.', 'heroicon-o-building-library', IndustriesResource::getUrl()],
            ['Job templates', 'Saved starting points for new jobs.', 'heroicon-o-document-duplicate', JobTemplatesResource::getUrl()],
        ];
    }
}
