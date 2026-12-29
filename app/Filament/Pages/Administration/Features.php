<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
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

class Features extends Page implements HasForms
{
    use AdministrationOnly;
    use InteractsWithForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Features';

    protected static ?string $slug = 'administration/features';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Features'];
    }

    public function mount(): void
    {
        $this->form->fill(collect(FeatureFlags::available())->mapWithKeys(fn ($f, $key) => [$key => FeatureFlags::enabled($key)])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Switchable features')
                ->description('Turning a feature off hides its pages from the menu and blocks them for everyone.')
                ->schema(collect(FeatureFlags::available())->map(fn (array $f, string $key) => Toggle::make($key)->label($f['label'])->helperText($f['description']))->values()->all()),
        ]);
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
        $account = Auth::user()->account;
        $settings = $account->settings ?? [];
        data_set($settings, 'features', $this->form->getState());
        $account->update(['settings' => $settings]);

        Notification::make()->title('Features saved')->success()->send();
    }
}
