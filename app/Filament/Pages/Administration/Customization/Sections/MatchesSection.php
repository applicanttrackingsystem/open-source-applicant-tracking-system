<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Resources\Administration\CustomFields\CustomFieldsResource;
use App\Filament\Support\AdministrationOnly;

class MatchesSection extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Matches';

    protected static ?string $slug = 'administration/customization/matches';

    protected function intro(): string
    {
        return 'Shape the link between a candidate and a job.';
    }

    protected function links(): array
    {
        return [
            ['Custom fields', 'Extra fields on matches.', 'heroicon-o-rectangle-stack', CustomFieldsResource::getUrl('index', ['tableFilters' => ['entity_type' => ['value' => 'match']]])],
        ];
    }
}
