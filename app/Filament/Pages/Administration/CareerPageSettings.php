<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use App\Models\Attachment;
use App\Models\CareerPage;
use App\Services\CareerApplications;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class CareerPageSettings extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Career page';

    protected static ?string $slug = 'administration/career-page';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Career page'];
    }

    public function mount(): void
    {
        $page = CareerPage::query()->first();
        $this->form->fill(['is_enabled' => (bool) $page?->is_enabled, 'slug' => $page?->slug, 'theme' => $page ? CareerApplications::theme($page) : CareerApplications::THEME]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Career page')
                    ->description('Publish your open jobs on a public page.')
                    ->schema([
                        Toggle::make('is_enabled')->label('Enable career page'),
                        TextInput::make('slug')->label('Page address')->prefix('/careers/')->maxLength(100)->alphaDash()->required(fn ($get): bool => (bool) $get('is_enabled'))
                            ->rule(fn () => Rule::unique('career_pages', 'slug')->ignore(CareerPage::query()->value('id')))
                            ->helperText('Jobs appear there once "Publish to career page" is on and the job is Active.'),
                    ]),
                Section::make('Look')->description('What visitors see above your jobs.')->columns(2)->statePath('theme')->schema([
                    FileUpload::make('logo')->image()->acceptedFileTypes(Attachment::PICTURES)->disk('public')->directory('accounts/career-logos')->visibility('public')->maxSize(2048),
                    ColorPicker::make('color')->label('Main colour')->hex()->regex('/^#[0-9a-fA-F]{6}$/')->required()->helperText('Used behind white text, so pick a dark one.'),
                    TextInput::make('headline')->maxLength(150)->placeholder('Build the future with us'),
                    TextInput::make('website')->label('Company website')->url()->maxLength(255),
                    RichEditor::make('about')->label('About the company')->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList']])->columnSpanFull(),
                ]),
                Section::make('Application form')->columns(2)->statePath('theme')->schema([
                    Toggle::make('resume_required')->label('Resume is required'),
                    Toggle::make('phone_required')->label('Phone number is required'),
                    Toggle::make('show_salary')->label('Show salary on jobs'),
                    TextInput::make('privacy_url')->label('Privacy policy address')->url()->maxLength(255),
                    Textarea::make('thanks')->label('Message after applying')->rows(2)->maxLength(500)->placeholder('Thank you. Your application has been sent.')->columnSpanFull(),
                ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        $page = CareerPage::query()->first();

        return [
            Action::make('feed')
                ->label('Job board feed')
                ->icon('heroicon-o-rss')
                ->color('gray')
                ->visible((bool) $page?->is_enabled && filled($page?->slug))
                ->url(fn (): string => route('feeds.jobs', ['slug' => $page->slug]), shouldOpenInNewTab: true),
            Action::make('open')
                ->label('Open career page')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible((bool) $page?->is_enabled && filled($page?->slug))
                ->url(fn (): string => route('careers.index', ['slug' => $page->slug]), shouldOpenInNewTab: true),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $page = CareerPage::query()->first() ?? new CareerPage(['account_id' => auth()->user()->account_id]);
        $page->fill(['is_enabled' => $data['is_enabled'], 'slug' => $data['slug'], 'theme_json' => $data['theme'] + ($page->theme_json ?? [])])->save();

        Notification::make()->title('Career page saved')->success()->send();
    }
}
