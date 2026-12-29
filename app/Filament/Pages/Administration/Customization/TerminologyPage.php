<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Pages\Administration\Customization\Sections\CustomizationHub;
use App\Filament\Support\AdministrationOnly;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TerminologyPage extends Page implements HasForms
{
    use AdministrationOnly;
    use InteractsWithForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Name';

    protected static ?string $slug = 'administration/customization/organizations/name';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getBreadcrumbs(): array
    {
        return [CustomizationHub::getUrl() => 'Workspace Setup', 'Name'];
    }

    public function mount(): void
    {
        $this->form->fill([
            'organization_singular' => Terminology::organization(),
            'organization_plural' => Terminology::organizations(),
            'placement_singular' => Terminology::placement(),
            'placement_plural' => Terminology::for('placement', 'plural'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Organizations')
                ->description(Terminology::text('Now showing :clients. Recruitment agencies get Clients, companies get Departments.'))
                ->columns(2)
                ->schema([
                    TextInput::make('organization_singular')->label('Singular')->required()->maxLength(40),
                    TextInput::make('organization_plural')->label('Plural')->required()->maxLength(40),
                ]),
            Section::make(Terminology::placements())
                ->columns(2)
                ->schema([
                    TextInput::make('placement_singular')->label('Singular')->required()->maxLength(40),
                    TextInput::make('placement_plural')->label('Plural')->required()->maxLength(40),
                ]),
        ])->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save changes')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $accountId = Auth::user()->account_id;
        $state = $this->form->getState();

        foreach (['organization', 'placement'] as $key) {
            DB::table('account_terminology')->updateOrInsert(
                ['account_id' => $accountId, 'term_key' => $key],
                ['singular' => $state["{$key}_singular"], 'plural' => $state["{$key}_plural"]],
            );
        }

        Terminology::flush();
        Notification::make()->title('Names saved')->success()->send();
    }
}
