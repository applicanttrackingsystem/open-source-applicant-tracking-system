<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Support\AdministrationOnly;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;

class OrganizationVisibility extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Visibility';

    protected static ?string $slug = 'administration/customization/organizations/visibility';

    protected function settingPath(): string
    {
        return 'organization_visibility';
    }

    protected function defaults(): array
    {
        return ['default' => 'public', 'restrict_confidential' => false];
    }

    /** @return array<string, string> what this person may choose; the current value always stays */
    public static function choices(?string $current = null): array
    {
        $options = Options::visibilityOptions();
        $user = auth()->user();

        if ($current !== 'confidential' && $user?->account?->setting('organization_visibility.restrict_confidential') && ! $user->hasPermission('administration.edit')) {
            unset($options['confidential']);
        }

        return $options;
    }

    protected function fields(): array
    {
        return [
            Section::make('Default visibility')
                ->description(Terminology::text('Applied to every new :client. Each record can still be changed.'))
                ->schema([Select::make('default')->options(Options::visibilityOptions())->required()->native(false)]),
            Section::make('What each choice means')->schema([
                Text::make(Terminology::text('Public: everyone who can open :clients.')),
                Text::make(Terminology::text('Team and Confidential: the owner and the :client\'s team.')),
                Text::make('Private: only the owner.'),
                Text::make(Terminology::text('Admins always see everything. Jobs, contacts and matches follow their :client; people on a job\'s own team still see that job.')),
            ]),
            Section::make('Restrict confidential')
                ->schema([Toggle::make('restrict_confidential')->label(Terminology::text('Only administrators may mark a :client as Confidential'))]),
        ];
    }
}
