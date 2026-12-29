<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration\Customization\CreationFormPage;
use App\Filament\Pages\Administration\Customization\OrganizationVisibility;
use App\Filament\Pages\Administration\Customization\TerminologyPage;
use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Resources\Administration\OrganizationStages\OrganizationStagesResource;
use App\Filament\Resources\Administration\Tags\TagsResource;
use App\Filament\Support\AdministrationOnly;
use App\Support\Terminology;

class OrganizationsSection extends CustomizationSection
{
    use AdministrationOnly;

    public function getTitle(): string
    {
        return Terminology::organizations();
    }

    protected static ?string $slug = 'administration/customization/organizations';

    protected function intro(): string
    {
        return Terminology::text('Shape :client records.');
    }

    protected function links(): array
    {
        return [
            ['Name', 'What you call the organizations you work for.', 'heroicon-o-pencil-square', TerminologyPage::getUrl()],
            ['Custom fields', 'Extra fields on organizations.', 'heroicon-o-rectangle-stack', CustomFieldsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'organization']]])],
            ['Creation form', 'Hide optional fields on the new-organization form.', 'heroicon-o-document-text', CreationFormPage::getUrl(['entity' => 'organizations'])],
            ['Pipeline stages', 'The steps from first contact to signed.', 'heroicon-o-arrow-path', OrganizationStagesResource::getUrl()],
            ['Tags', 'Labels you can put on organizations.', 'heroicon-o-tag', TagsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'organization']]])],
            ['Visibility', 'Who can see a new organization by default.', 'heroicon-o-eye', OrganizationVisibility::getUrl()],
        ];
    }
}
