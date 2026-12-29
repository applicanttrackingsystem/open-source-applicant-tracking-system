<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Services\GithubProfiles;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

/** Searches GitHub's public directory of developers. */
class GithubSourcing extends Page implements HasTable
{
    use InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Sourcing Hub';

    protected static ?string $slug = 'sourcing/github';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, ?string>|null what was asked for when Search was pressed */
    public ?array $asked = null;

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('sourcing') && FeatureFlags::enabled('profile_enrichment') && (bool) auth()->user()?->hasPermission('candidates.view');
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return SourcingHub::switch('github');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Find developers on GitHub')->columns(3)
                ->description('Searches public profiles. These words go to GitHub; nothing from your database does.')
                ->schema([
                    TextInput::make('language')->label('Programming language')->placeholder('PHP')->maxLength(40)->requiredWithoutAll(['data.location', 'data.words']),
                    TextInput::make('location')->placeholder('Pune')->maxLength(60),
                    TextInput::make('words')->label('Name or words in profile')->maxLength(80),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('search')
                ->footer([Actions::make([Action::make('search')->label('Search GitHub')->icon('heroicon-o-magnifying-glass')->submit('search')])]),
            EmbeddedTable::make(),
        ]);
    }

    public function search(): void
    {
        $this->asked = $this->form->getState();
        $this->resetPage();
        $this->flushCachedTableRecords();
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (int $page): LengthAwarePaginator {
                $found = ['total' => 0, 'people' => []];

                if ($this->asked !== null) {
                    try {
                        $found = app(GithubProfiles::class)->search(auth()->user()->account, (string) ($this->asked['words'] ?? ''), $this->asked['language'] ?? null, $this->asked['location'] ?? null, $page);
                    } catch (Throwable $exception) {
                        Notification::make()->title('Search failed')->body(str($exception->getMessage())->limit(200))->warning()->send();
                    }
                }

                // GitHub hands out the first thousand results only.
                return new LengthAwarePaginator(collect($found['people'])->keyBy('login'), min($found['total'], 1000), GithubProfiles::PER_PAGE, $page);
            })
            ->paginationPageOptions([GithubProfiles::PER_PAGE])->defaultPaginationPageOption(GithubProfiles::PER_PAGE)
            ->columns([
                TextColumn::make('name')->label('Person')->weight('bold')->color('primary')->url(fn (array $record): string => $record['url'], shouldOpenInNewTab: true)->description(fn (array $record): string => '@'.$record['login']),
                TextColumn::make('bio')->label('About')->wrap()->width('18rem')->extraAttributes(['style' => 'min-width: 16rem'])->limit(120)->placeholder('—'),
                TextColumn::make('company')->placeholder('—'),
                TextColumn::make('location')->placeholder('—'),
                TextColumn::make('repositories')->label('Projects')->placeholder('—'),
                TextColumn::make('followers')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('add')->label('Add candidate')->icon('heroicon-o-user-plus')
                    ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.create'))
                    ->requiresConfirmation()
                    ->modalDescription('Saves their public profile and matching skills. No email address is taken: GitHub does not allow its data to be used for unasked mail. Tell the person where you found them.')
                    ->action(function (array $record): void {
                        try {
                            $candidate = app(GithubProfiles::class)->add($record['login']);
                        } catch (Throwable $exception) {
                            Notification::make()->title('Not added')->body(str($exception->getMessage())->limit(200))->warning()->send();

                            return;
                        }

                        Notification::make()->title($candidate->wasRecentlyCreated ? $candidate->full_name.' was added' : $candidate->full_name.' is already on file')->success()
                            ->actions([Action::make('open')->label('Open')->url(CandidateResource::getUrl('view', ['record' => $candidate]))])->send();
                    }),
            ])
            ->emptyStateHeading(fn (): string => $this->asked === null ? 'Fill in the form and press Search' : 'Nobody found')
            ->emptyStateDescription(null);
    }
}
