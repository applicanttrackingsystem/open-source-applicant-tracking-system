<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use App\Models\CareerPage;
use App\Models\Job;
use App\Models\JobPublication;
use App\Services\CareerApplications;
use App\Support\JobBoards as Boards;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class JobBoards extends Page implements HasForms, HasTable
{
    use AdministrationOnly, InteractsWithForms, InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Job boards';

    protected static ?string $slug = 'administration/job-boards';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Job boards'];
    }

    private function page(): ?CareerPage
    {
        $page = CareerPage::query()->first();

        return $page?->is_enabled && filled($page->slug) ? $page : null;
    }

    public function mount(): void
    {
        $page = CareerPage::query()->first();
        $this->form->fill(collect(Boards::BOARDS)->mapWithKeys(fn ($board, $key) => [$key => Boards::enabled(auth()->user()->account, $key)])->all()
            + ['google_jobs' => $page ? CareerApplications::theme($page)['google_jobs'] : true]);
    }

    public function form(Schema $schema): Schema
    {
        $slug = $this->page()?->slug;

        return $schema->statePath('data')->components([
            Section::make('Google job search')
                ->description('Google finds career pages by itself. It only picks up jobs that have a description, and can take some days.')
                ->schema([Toggle::make('google_jobs')->label('Describe my jobs to Google')]),
            Section::make('Boards that read a feed')
                ->description('Switch a board on, save, then give it the address. The board decides whether to accept it.')
                ->schema(collect(Boards::BOARDS)->flatMap(fn (array $board, string $key): array => [
                    Toggle::make($key)->label($board[0])->helperText($board[1])->live(),
                    TextInput::make("{$key}_url")->hiddenLabel()->readOnly()->copyable()->dehydrated(false)
                        ->visible(fn (Get $get): bool => $slug !== null && (bool) $get($key))
                        ->formatStateUsing(fn (): string => $slug ? route('feeds.jobs', ['slug' => $slug, 'board' => $key]) : ''),
                ])->all()),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        if (! $this->page()) {
            return $schema->components([
                Section::make('The career page is switched off')
                    ->icon('heroicon-o-globe-alt')
                    ->description('Jobs reach boards through your career page. Switch it on first.')
                    ->schema([Actions::make([Action::make('enable')->label('Set up career page')->url(CareerPageSettings::getUrl())])]),
            ]);
        }

        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save changes')->submit('save')])]),
            Section::make('Publishing history')->description('When each job went on and off your career page and its feeds.')->schema([EmbeddedTable::make()]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $account = auth()->user()->account;
        $settings = $account->settings ?? [];
        $settings['job_boards'] = array_map('boolval', array_intersect_key($data, Boards::BOARDS));
        $account->update(['settings' => $settings]);

        $page = CareerPage::query()->firstOrFail();
        $page->update(['theme_json' => ['google_jobs' => (bool) $data['google_jobs']] + ($page->theme_json ?? [])]);

        Notification::make()->title('Job boards saved')->success()->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => JobPublication::query()->whereIn('job_id', Job::query()->select('id'))->with('job'))
            ->columns([
                TextColumn::make('job.position_name')->label('Job')->weight('bold')->searchable(),
                TextColumn::make('board_name')->label('Where')->badge()->placeholder('—'),
                TextColumn::make('published_at')->label('Published')->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('unpublished_at')->label('Taken down')->dateTime()->placeholder('Still live'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Nothing published yet');
    }
}
