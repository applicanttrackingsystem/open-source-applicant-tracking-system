<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Pages\Administration\Customization\Sections\CustomizationHub;
use App\Filament\Support\AdministrationOnly;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Base for workspace-level setting pages. Values live in accounts.settings under settingPath().
 */
abstract class AccountSettingPage extends Page implements HasForms
{
    use AdministrationOnly;
    use InteractsWithForms;

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed> */
    public ?array $data = [];

    abstract protected function settingPath(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function defaults(): array;

    /**
     * @return array<int, Component>
     */
    abstract protected function fields(): array;

    public function getBreadcrumbs(): array
    {
        return [static::parentUrl() => static::parentLabel(), static::getTitle()];
    }

    protected static function parentUrl(): string
    {
        return CustomizationHub::getUrl();
    }

    protected static function parentLabel(): string
    {
        return 'Workspace Setup';
    }

    public function mount(): void
    {
        $saved = Auth::user()->account->setting($this->settingPath(), []);

        $this->form->fill(array_merge($this->defaults(), is_array($saved) ? $saved : []));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields())->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save changes')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $account = Auth::user()->account;
        $settings = $account->settings ?? [];
        data_set($settings, $this->settingPath(), $this->form->getState());

        $account->update(['settings' => $settings]);

        Notification::make()->title('Settings saved')->success()->send();
    }
}
