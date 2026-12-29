<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Interview\InterviewAction;
use App\Filament\Interview\ScorecardAction;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\DropReason;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use App\Services\MatchService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CandidateMatchesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'matches';

    protected static ?string $title = 'Jobs';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['job', 'stage', 'owner', 'dropReason']))
            ->emptyStateIcon('heroicon-o-briefcase')
            ->emptyStateHeading('No jobs yet')
            ->emptyStateDescription('This candidate has not been added to any job.')
            ->columns([
                TextColumn::make('job.position_name')
                    ->label('Position Name')
                    ->color('primary')
                    ->url(fn (JobMatch $record) => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null),
                TextColumn::make('stage.name')->label('Match Stage')->badge()->color('info'),
                TextColumn::make('is_dropped')->label('Dropped')->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
                TextColumn::make('dropReason.name')->label('Drop Reasons')->placeholder(''),
                TextColumn::make('owner.displayName')->label('Match Owner')->placeholder('—'),
                TextColumn::make('created_at')->label('Match Created')->dateTime()->sortable(),
                TextColumn::make('ai_score')->label('AI score')->badge()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('addToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                    ->label('Add to job')
                    ->icon('heroicon-o-plus')
                    ->form([
                        Select::make('job_id')
                            ->label('Job')
                            ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(fn (array $data, RelationManager $livewire) => app(MatchService::class)->addToJob(
                        $livewire->getOwnerRecord()->id,
                        Job::query()->findOrFail($data['job_id']),
                    )),
            ])
            ->recordActions([
                Action::make('viewJob')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->tooltip('View job')
                    ->url(fn (JobMatch $record) => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null),
                ActionGroup::make([
                    Action::make('move')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Move')
                        ->icon('heroicon-o-arrows-right-left')
                        ->form(fn (JobMatch $record) => [
                            Select::make('stage_id')
                                ->label('Stage')
                                ->options(fn () => $record->job?->stages()->pluck('name', 'id') ?? collect())
                                ->default($record->stage_id)
                                ->required(),
                        ])
                        ->action(function (JobMatch $record, array $data) {
                            $stage = JobPipelineStage::query()->findOrFail($data['stage_id']);
                            app(MatchService::class)->move($record, $stage);
                        }),
                    Action::make('drop')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Drop')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->form([
                            Select::make('drop_reason_id')
                                ->label('Drop reason')
                                ->options(fn () => DropReason::query()->orderBy('name')->pluck('name', 'id'))
                                ->required(),
                            Textarea::make('comment')->label('Comment'),
                        ])
                        ->action(fn (JobMatch $record, array $data) => app(MatchService::class)->drop($record, $data['drop_reason_id'], $data['comment'] ?? null)),
                    ScorecardAction::make(),
                    InterviewAction::make(),
                    DeleteAction::make()->label('Remove'),
                ])->label('')->icon('heroicon-o-ellipsis-vertical'),
            ]);
    }
}
