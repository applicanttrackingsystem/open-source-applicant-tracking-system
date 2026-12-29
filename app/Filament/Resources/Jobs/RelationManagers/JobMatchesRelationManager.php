<?php

namespace App\Filament\Resources\Jobs\RelationManagers;

use App\Filament\Interview\InterviewAction;
use App\Filament\Interview\ScorecardAction;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\Actions\AddCandidateAction;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\DropReason;
use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use App\Services\MatchService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JobMatchesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'matches';

    protected static ?string $title = 'Candidates';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['candidate', 'stage']))
            ->columns([
                TextColumn::make('candidate.full_name')
                    ->label('Candidate')
                    ->weight('bold')
                    ->searchable()
                    ->url(fn (JobMatch $record) => $record->candidate ? CandidateResource::getUrl('view', ['record' => $record->candidate]) : null),
                TextColumn::make('candidate.current_position')->label('Current position')->limit(28),
                TextColumn::make('stage.name')->label('Stage')->badge()->color('info'),
                TextColumn::make('ai_score')->label('AI score')->badge()->placeholder('—'),
                TextColumn::make('is_dropped')->label('Status')->badge()->formatStateUsing(fn ($state) => $state ? 'Dropped' : 'Active')->color(fn ($state) => $state ? 'danger' : 'success'),
                TextColumn::make('created_at')->label('Added')->dateTime()->sortable(),
            ])
            ->headerActions([
                Action::make('board')
                    ->label('Board view')
                    ->icon('heroicon-o-view-columns')
                    ->url(fn (RelationManager $livewire) => JobResource::getUrl('board', ['record' => $livewire->getOwnerRecord()])),
                AddCandidateAction::make(fn () => $this->getOwnerRecord()),
            ])
            ->emptyStateHeading('No candidates have been added to this job yet')
            ->emptyStateDescription('Add candidates to track them through the stages of this job.')
            ->recordActions([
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
                        app(MatchService::class)->move($record, JobPipelineStage::query()->findOrFail($data['stage_id']));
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
            ]);
    }
}
