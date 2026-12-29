<?php

namespace App\Filament\Pages;

use App\Models\Candidate;
use App\Models\Job;
use App\Services\MatchService;
use App\Support\FeatureFlags;
use App\Support\Options;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SourcingHub extends Page implements HasTable
{
    use InteractsWithTable;

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('sourcing') && (bool) auth()->user()?->hasPermission('candidates.view');
    }

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|\UnitEnum|null $navigationGroup = 'Setup & Insights';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Sourcing Hub';

    protected static ?string $title = 'Sourcing Hub';

    protected static ?string $slug = 'sourcing';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** @return array<int, Action> the parts of the Sourcing Hub */
    public static function switch(string $current): array
    {
        return collect(['own' => ['Your database', 'heroicon-o-circle-stack', self::class], 'web' => ['Search the web', 'heroicon-o-globe-alt', WebSourcing::class]]
            + (GithubSourcing::canAccess() ? ['github' => ['GitHub developers', 'heroicon-o-code-bracket', GithubSourcing::class]] : []))
            ->map(fn (array $view, string $key) => Action::make("view_{$key}")->label($view[0])->icon($view[1])
                ->color($key === $current ? 'primary' : 'gray')->outlined($key !== $current)->url($view[2]::getUrl()))
            ->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return self::switch('own');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('People already in your database who are not on any job yet. Filter, then match them to a job.'),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Candidate::query()->doesntHave('matches')->with('skills'))
            ->columns([
                TextColumn::make('full_name')->label('Candidate')->weight('bold')->searchable()->sortable(),
                TextColumn::make('current_position')->label('Current position')->searchable()->placeholder('—'),
                TextColumn::make('current_company')->label('Company')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('location')->icon('heroicon-m-map-pin')->searchable()->placeholder('—'),
                TextColumn::make('years_of_experience')->label('Experience (years)')->sortable()->placeholder('—'),
                TextColumn::make('skills.name')->label('Skills')->badge()->limitList(3),
                TextColumn::make('created_at')->label('Added')->date()->sortable(),
            ])
            ->filters([
                Filter::make('job_title')->schema([TextInput::make('job_title')->label('Job title contains')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['job_title'] ?? null, fn ($q, $v) => $q->where('current_position', 'like', "%{$v}%"))),
                SelectFilter::make('location')->options(fn () => Candidate::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location', 'location')),
                SelectFilter::make('skills')->relationship('skills', 'name')->multiple()->searchable()->preload(),
                SelectFilter::make('source')->options(Options::sources()),
                Filter::make('experience')->schema([TextInput::make('min_years')->label('Minimum years')->numeric()])
                    ->query(fn (Builder $query, array $data) => $query->when($data['min_years'] ?? null, fn ($q, $v) => $q->where('years_of_experience', '>=', $v))),
            ])
            ->recordActions([
                Action::make('addToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                    ->label('Match to a job')
                    ->icon('heroicon-o-plus-circle')
                    ->schema([Select::make('job_id')->label('Job')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))->searchable()->required()])
                    ->action(fn (Candidate $record, array $data) => app(MatchService::class)->addToJob($record->id, Job::query()->findOrFail($data['job_id']))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('addToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                        ->label('Match to a job')
                        ->icon('heroicon-o-plus-circle')
                        ->schema([Select::make('job_id')->label('Job')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))->searchable()->required()])
                        ->action(function ($records, array $data): void {
                            $job = Job::query()->findOrFail($data['job_id']);
                            $records->each(fn (Candidate $record) => app(MatchService::class)->addToJob($record->id, $job));
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
