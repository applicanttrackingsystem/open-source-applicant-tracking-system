<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Support\AdministrationOnly;
use App\Support\Terminology;

class CustomizationHub extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Workspace Setup';

    protected static ?string $slug = 'administration/customization';

    protected function intro(): string
    {
        return 'Choose what each record type looks like and how it behaves.';
    }

    protected function links(): array
    {
        return [
            ['Dashboard', 'Pick the widgets shown on Home.', 'heroicon-o-home', DashboardSection::getUrl()],
            ['Candidates', 'Custom fields, creation form, tags and industries.', 'heroicon-o-users', CandidatesSection::getUrl()],
            ['Jobs', 'Custom fields, creation form, pipelines, drop reasons, tags, industries and templates.', 'heroicon-o-briefcase', JobsSection::getUrl()],
            [Terminology::organizations(), 'Name, custom fields, creation form, tags and visibility.', 'heroicon-o-building-office', OrganizationsSection::getUrl()],
            ['Contacts and guests', 'Custom fields, creation form and guest defaults.', 'heroicon-o-identification', ContactsSection::getUrl()],
            ['Matches', 'Custom fields on matches.', 'heroicon-o-link', MatchesSection::getUrl()],
        ];
    }
}
