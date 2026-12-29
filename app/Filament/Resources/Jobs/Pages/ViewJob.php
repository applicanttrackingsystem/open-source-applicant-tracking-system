<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Enums\JobStatus;
use App\Filament\Pages\Copilot;
use App\Filament\Resources\Jobs\Actions\AddCandidateAction;
use App\Filament\Resources\Jobs\JobResource;
use App\Models\Job;
use App\Models\Tag;
use App\Models\User;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Illuminate\Contracts\Support\Htmlable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewJob extends ViewRecord
{
    protected static string $resource = JobResource::class;

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function headerInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getRecord())
            ->components([
                Section::make()->schema([
                    Flex::make([
                        TextEntry::make('initials')
                            ->hiddenLabel()
                            ->state(fn ($record): string => strtoupper(mb_substr((string) $record->organization?->name, 0, 2)) ?: 'JB')
                            ->badge()
                            ->color('primary')
                            ->size(TextSize::Large)
                            ->grow(false),
                        Grid::make(1)->gap(false)->schema([
                            TextEntry::make('position_name')->hiddenLabel()->weight('bold')->size(TextSize::Large),
                            Flex::make([
                                TextEntry::make('is_published')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => $state ? 'Published' : 'Not published')
                                    ->color(fn ($state) => $state ? 'success' : 'warning')
                                    ->grow(false),
                                TextEntry::make('status')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => $state?->label())
                                    ->color(fn ($state) => $state?->color())
                                    ->grow(false),
                                TextEntry::make('owner.display_name')->hiddenLabel()->badge()->color('gray')->icon('heroicon-m-user')->placeholder('No owner')->grow(false),
                                TextEntry::make('priority')->hiddenLabel()->badge()->color('warning')->icon('heroicon-m-star')
                                    ->formatStateUsing(fn ($state): string => Job::PRIORITIES[$state] ?? '')
                                    ->visible(fn ($record): bool => filled($record->priority))
                                    ->grow(false),
                                TextEntry::make('tags.name')->hiddenLabel()->badge()->placeholder('No tags')->grow(false),
                            ]),
                            Flex::make([
                                TextEntry::make('organization.name')->hiddenLabel()->icon('heroicon-m-building-office')->color('gray')->grow(false),
                                TextEntry::make('location')->hiddenLabel()->icon('heroicon-m-map-pin')->color('gray')->placeholder('No location')->grow(false),
                                TextEntry::make('salary_range')
                                    ->hiddenLabel()
                                    ->icon('heroicon-m-banknotes')
                                    ->color('gray')
                                    ->state(fn ($record): string => filled($record->min_salary) || filled($record->max_salary)
                                        ? trim(($record->currency ?: '').' '.number_format((float) $record->min_salary).' - '.number_format((float) $record->max_salary))
                                        : 'Negotiable - Negotiable')
                                    ->grow(false),
                            ]),
                        ]),
                        Grid::make(3)->schema([
                            TextEntry::make('hired_count')->label('Hired')->badge()->color('success')
                                ->state(fn ($record): int => $record->matches()->whereNotNull('hired_at')->count()),
                            TextEntry::make('pipeline_count')->label('In pipeline')->badge()->color('info')
                                ->state(fn ($record): int => $record->matches()->where('is_dropped', false)->whereNull('hired_at')->count()),
                            TextEntry::make('dropped_count')->label('Dropped')->badge()->color('gray')
                                ->state(fn ($record): int => $record->matches()->where('is_dropped', true)->count()),
                        ])->grow(false),
                        Actions::make([
                            Action::make('askAI')
                                ->label('Ask AI')
                                ->icon('heroicon-o-sparkles')
                                ->url(fn () => Copilot::getUrl(['job' => $this->getRecord()->getKey()])),
                            ActionGroup::make(collect(JobStatus::cases())->map(fn (JobStatus $status) => Action::make('status_'.$status->value)
                                ->label($status->label())
                                ->disabled(fn (): bool => $this->getRecord()->status === $status)
                                ->action(fn () => $this->getRecord()->update(['status' => $status])))->all())
                                ->label(fn (): string => $this->getRecord()->status?->label() ?? 'Status')
                                ->icon('heroicon-m-chevron-down')
                                ->color('gray')
                                ->button()
                                ->visible(fn (): bool => JobResource::canEdit($this->getRecord())),
                            ActionGroup::make($this->getMoreActions())
                                ->label('More Options')
                                ->icon('heroicon-o-ellipsis-vertical'),
                        ])->grow(false),
                    ])->from('xl'),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('headerInfolist'),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getTabComponents(): array
    {
        $record = $this->getRecord();

        return array_filter([
            0 => $this->getRelationManagerTabComponent(0)?->label('Candidates')->icon('heroicon-o-users')->badge($record->matches()->count())->badgeColor('success'),
            '' => $this->getContentTabComponent()->label('Summary')->icon('heroicon-o-document-text'),
            1 => $this->getRelationManagerTabComponent(1)?->label('Team')->icon('heroicon-o-user-group')->badge($record->team()->count())->badgeColor('success'),
            2 => $this->getRelationManagerTabComponent(2)?->label('Recommendations')->icon('heroicon-o-light-bulb'),
            3 => $this->getRelationManagerTabComponent(3)?->label('Activities')->icon('heroicon-o-calendar-days'),
            4 => $this->getRelationManagerTabComponent(4)?->label('Notes')->icon('heroicon-o-pencil-square'),
            5 => $this->getRelationManagerTabComponent(5)?->label('Interviews')->icon('heroicon-o-chat-bubble-left-right'),
            6 => $this->getRelationManagerTabComponent(6)?->label('Attachments')->icon('heroicon-o-paper-clip'),
            7 => $this->getRelationManagerTabComponent(7)?->label('Sourcing')->icon('heroicon-o-magnifying-glass'),
            8 => $this->getRelationManagerTabComponent(8)?->label('Reports')->icon('heroicon-o-chart-bar'),
            9 => $this->getRelationManagerTabComponent(9)?->label('History')->icon('heroicon-o-clock'),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getMoreActions(): array
    {
        return [
            Action::make('board')
                ->label('Pipeline board')
                ->icon('heroicon-o-view-columns')
                ->url(fn () => JobResource::getUrl('board', ['record' => $this->getRecord()])),
            AddCandidateAction::make(fn () => $this->getRecord()),
            Action::make('tags')
                ->label('Tags and priority')
                ->icon('heroicon-o-tag')
                ->visible(fn (): bool => JobResource::canEdit($this->getRecord()))
                ->fillForm(fn (): array => [
                    'tags' => $this->getRecord()->tags()->pluck('name')->all(),
                    'priority' => $this->getRecord()->priority,
                ])
                ->schema([
                    TagsInput::make('tags')
                        ->suggestions(fn (): array => Tag::query()->where('entity_type', 'job')->orderBy('name')->pluck('name')->all())
                        ->nestedRecursiveRules(['max:100']),
                    Select::make('priority')->options(Job::PRIORITIES)->placeholder('No priority')->native(false),
                ])
                ->action(function (array $data): void {
                    abort_unless(JobResource::canEdit($this->getRecord()), 403);
                    $ids = collect($data['tags'] ?? [])->map(fn (string $name) => Tag::query()->firstOrCreate([
                        'account_id' => auth()->user()->account_id,
                        'entity_type' => 'job',
                        'name' => trim($name),
                    ])->getKey());
                    $this->getRecord()->tags()->sync($ids->all());
                    $this->getRecord()->update(['priority' => $data['priority']]);
                }),
            Action::make('transferOwnership')
                ->label('Transfer Ownership')
                ->icon('heroicon-o-arrows-right-left')
                ->visible(fn (): bool => JobResource::canEdit($this->getRecord()))
                ->schema([
                    Select::make('owner_id')
                        ->label('New owner')
                        ->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->where('is_active', true)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()]))
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $owner = User::query()->where('account_id', auth()->user()->account_id)->findOrFail($data['owner_id']);
                    $this->getRecord()->update(['owner_id' => $owner->id]);
                    $this->getRecord()->team()->syncWithoutDetaching([$owner->id]);
                }),
            Action::make('edit')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.edit'))
                ->label('Edit')
                ->icon('heroicon-o-pencil-square')
                ->url(fn () => JobResource::getUrl('edit', ['record' => $this->getRecord()])),
            Action::make('duplicate')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.create'))
                ->label('Duplicate')
                ->icon('heroicon-o-document-duplicate')
                ->requiresConfirmation()
                ->action(function () {
                    $record = $this->getRecord();
                    $copy = $record->replicate(['reference']);
                    $copy->reference = null;
                    $copy->position_name = $record->position_name.' (copy)';
                    $copy->status = JobStatus::Planning;
                    $copy->is_published = false;
                    $copy->created_by = auth()->id();
                    $copy->owner_id = auth()->id();
                    $copy->save();
                    $this->redirect(JobResource::getUrl('view', ['record' => $copy]));
                }),
            Action::make('export')
                ->label('Export')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.export'))
                ->action(fn () => $this->export()),
            Action::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.edit'))
                ->label('Archive')
                ->icon('heroicon-o-archive-box')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $this->getRecord()->forceFill(['is_archived' => true])->save();
                    $this->redirect(JobResource::getUrl('index'));
                }),
        ];
    }

    public function export(): StreamedResponse
    {
        abort_unless((bool) auth()->user()?->hasPermission('jobs.export'), 403);
        $job = $this->getRecord()->load(['organization', 'owner']);
        $row = [
            'Reference' => $job->reference,
            'Position' => $job->position_name,
            Terminology::organization() => $job->organization?->name,
            'Status' => $job->status?->label(),
            'Location' => $job->location,
            'Headcount' => $job->headcount,
            'Minimum salary' => $job->min_salary,
            'Maximum salary' => $job->max_salary,
            'Currency' => $job->currency,
            'Owner' => $job->owner?->displayName(),
        ];

        return response()->streamDownload(function () use ($row): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_keys($row), escape: '');
            // A leading = + - @ would run as a formula in a spreadsheet.
            fputcsv($out, array_map(fn ($value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : $value, $row), escape: '');
            fclose($out);
        }, 'job-'.$job->reference.'.csv');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
