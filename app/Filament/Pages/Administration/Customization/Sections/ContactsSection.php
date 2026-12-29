<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration\Customization\CreationFormPage;
use App\Filament\Pages\Administration\Customization\GuestVisibility;
use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Support\AdministrationOnly;

class ContactsSection extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Contacts and guests';

    protected static ?string $slug = 'administration/customization/contacts-and-guests';

    protected function intro(): string
    {
        return 'Shape contacts and what guests may see.';
    }

    protected function links(): array
    {
        return [
            ['Custom fields', 'Extra fields on contacts.', 'heroicon-o-rectangle-stack', CustomFieldsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'contact']]])],
            ['Contact creation form', 'Hide optional fields on the new-contact form.', 'heroicon-o-document-text', CreationFormPage::getUrl(['entity' => 'contacts-and-guests'])],
            ['Guest defaults', 'What a guest sees by default when a job is shared.', 'heroicon-o-eye', GuestVisibility::getUrl()],
        ];
    }
}
