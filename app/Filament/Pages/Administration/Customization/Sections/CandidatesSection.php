<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration\Customization\CreationFormPage;
use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Resources\Administration\Industries\IndustriesResource;
use App\Filament\Resources\Administration\Tags\TagsResource;
use App\Filament\Support\AdministrationOnly;

class CandidatesSection extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Candidates';

    protected static ?string $slug = 'administration/customization/candidates';

    protected function intro(): string
    {
        return 'Shape candidate records.';
    }

    protected function links(): array
    {
        return [
            ['Custom fields', 'Extra fields on candidate profiles.', 'heroicon-o-rectangle-stack', CustomFieldsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'candidate']]])],
            ['Creation form', 'Hide optional fields on the new-candidate form.', 'heroicon-o-document-text', CreationFormPage::getUrl(['entity' => 'candidates'])],
            ['Tags', 'Labels you can put on candidates.', 'heroicon-o-tag', TagsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'candidate']]])],
            ['Industries', 'Industries available on candidates.', 'heroicon-o-building-library', IndustriesResource::getUrl()],
        ];
    }
}
