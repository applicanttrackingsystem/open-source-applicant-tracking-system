<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\Settings;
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
 * Base for the personal settings pages. Values live in users.preferences under a page-specific key.
 */
abstract class PersonalSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed> */
    public ?array $data = [];

    abstract protected static function preferenceKey(): string;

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
        return [Settings::getUrl() => 'Settings', static::getTitle()];
    }

    public function mount(): void
    {
        $saved = Auth::user()->preferences[static::preferenceKey()] ?? [];

        $this->form->fill(array_merge($this->defaults(), $saved));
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
        $user = Auth::user();
        $preferences = $user->preferences ?? [];
        $preferences[static::preferenceKey()] = $this->form->getState();

        $user->update(['preferences' => $preferences]);

        Notification::make()->title('Settings saved')->success()->send();
    }
}
