<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Support\AdministrationOnly;
use App\Support\FormCustomization;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

class CreationFormPage extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Creation form';

    protected static ?string $slug = 'administration/customization/{entity}/creation-form';

    public string $entityKey = 'candidate';

    private const ROUTE_TO_ENTITY = [
        'candidates' => 'candidate',
        'jobs' => 'job',
        'organizations' => 'organization',
        'contacts-and-guests' => 'contact',
    ];

    protected function settingPath(): string
    {
        return "hidden_fields.{$this->entityKey}";
    }

    protected function defaults(): array
    {
        return [];
    }

    public function mount(string $entity = 'candidates'): void
    {
        $this->entityKey = self::ROUTE_TO_ENTITY[$entity] ?? abort(404);
        $fields = FormCustomization::entities()[$this->entityKey]['fields'];
        $hidden = FormCustomization::hiddenFields($this->entityKey);

        $this->form->fill(['shown' => array_values(array_diff(array_keys($fields), $hidden))]);
    }

    public function getHeading(): string
    {
        return FormCustomization::entities()[$this->entityKey]['label'].' creation form';
    }

    protected function fields(): array
    {
        $entity = FormCustomization::entities()[$this->entityKey] ?? FormCustomization::entities()['candidate'];

        return [
            Section::make('Optional fields')
                ->description('Untick a field to remove it from the creation form. Required fields are always shown, and existing records keep their data.')
                ->schema([
                    CheckboxList::make('shown')->label('Fields shown')->options($entity['fields'])->columns(['default' => 1, 'md' => 3])->bulkToggleable(),
                ]),
        ];
    }

    public function save(): void
    {
        $account = Auth::user()->account;
        $all = array_keys(FormCustomization::entities()[$this->entityKey]['fields']);
        $shown = $this->form->getState()['shown'] ?? [];

        $settings = $account->settings ?? [];
        data_set($settings, $this->settingPath(), array_values(array_diff($all, $shown)));
        $account->update(['settings' => $settings]);

        Notification::make()->title('Creation form saved')->success()->send();
    }
}
