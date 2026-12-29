<?php

namespace App\Filament\Resources\Matches\Tables;

use App\Filament\Interview\ScorecardAction;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ListLayout;
use App\Models\DropReason;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use App\Models\User;
use App\Services\MatchService;
use App\Support\CustomFields;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MatchesTable
{
    public static function configure(Table $table): Table
    {
        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->with(['candidate', 'job.organization', 'stage', 'owner']))
            ->columns([
                TextColumn::make('candidate.full_name')
                    ->label('Candidate name')
                    ->icon('heroicon-m-user-circle')
                    ->searchable()
                    ->weight('bold')
                    ->color('primary')
                    ->url(fn (JobMatch $record) => $record->candidate ? CandidateResource::getUrl('view', ['record' => $record->candidate]) : null),
                TextColumn::make('job.position_name')
                    ->label('Position name')
                    ->searchable()
                    ->color('primary')
                    ->url(fn (JobMatch $record) => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null),
                TextColumn::make('job.organization.name')->label(Terminology::organization())->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stage.name')->label('Match stage')->badge()->color('info'),
                TextColumn::make('is_dropped')->label('Dropped')->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
                TextColumn::make('dropReason.name')->label('Drop reasons')->placeholder('—'),
                TextColumn::make('owner.display_name')->label('Match owner')->icon('heroicon-m-user-circle')->color('primary')->placeholder('—'),
                TextColumn::make('ai_score')->label('AI score')->badge()->placeholder('—')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Match created date')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('stage_id')->label('Stage')->options(fn () => JobPipelineStage::query()->orderBy('position')->pluck('name', 'id')),
                SelectFilter::make('job_id')->label('Job')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id')),
                SelectFilter::make('owner_id')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])),
                SelectFilter::make('dropped')
                    ->label('Dropped')
                    ->options(['0' => 'No', '1' => 'Yes'])
                    ->default('0')
                    ->query(fn ($query, array $state) => match ($state['value'] ?? '0') {
                        '1' => $query->where('matches.is_dropped', true),
                        '0' => $query->where('matches.is_dropped', false),
                        default => $query,
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->modalHeading(fn (JobMatch $record) => $record->candidate?->full_name.' — '.$record->job?->position_name)
                    ->modalContent(fn (JobMatch $record) => view('filament.matches.details', ['match' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                ActionGroup::make([
                    Action::make('customFields')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Custom fields')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->visible(fn () => CustomFields::definitions('match')->isNotEmpty())
                        ->schema(fn () => CustomFields::section('match', standalone: true))
                        ->fillForm(fn (JobMatch $record) => CustomFields::definitions('match')
                            ->mapWithKeys(fn ($definition) => ['custom_field_'.$definition->id => CustomFields::read('match', $record, $definition)])
                            ->all())
                        ->action(function (JobMatch $record, array $data, Action $action): void {
                            foreach (CustomFields::definitions('match') as $definition) {
                                CustomFields::write('match', $record, $definition, $data['custom_field_'.$definition->id] ?? null);
                            }
                            Notification::make()->title('Custom fields saved')->success()->send();
                        }),
                    ScorecardAction::make(),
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
                        ->action(fn (JobMatch $record, array $data) => app(MatchService::class)->move($record, JobPipelineStage::query()->findOrFail($data['stage_id']))),
                    Action::make('drop')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Drop')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->form([
                            Select::make('drop_reason_id')->label('Drop reason')->options(fn () => DropReason::query()->orderBy('name')->pluck('name', 'id'))->required(),
                            Textarea::make('comment')->label('Comment'),
                        ])
                        ->action(fn (JobMatch $record, array $data) => app(MatchService::class)->drop($record, $data['drop_reason_id'], $data['comment'] ?? null)),
                    Action::make('restore')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Restore')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->visible(fn (JobMatch $record) => $record->is_dropped)
                        ->action(fn (JobMatch $record) => app(MatchService::class)->restore($record)),
                    Action::make('remove')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.delete'))
                        ->label('Remove')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (JobMatch $record) => $record->delete()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('move')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Move stage')
                        ->form([Select::make('stage_id')->options(fn () => JobPipelineStage::query()->orderBy('position')->pluck('name', 'id'))->required()])
                        ->action(function ($records, array $data) {
                            $stage = JobPipelineStage::query()->findOrFail($data['stage_id']);
                            foreach ($records as $record) {
                                try {
                                    app(MatchService::class)->move($record, $stage);
                                } catch (\Throwable) {
                                }
                            }
                        }),
                    BulkAction::make('drop')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.edit'))
                        ->label('Drop')
                        ->form([Select::make('drop_reason_id')->options(fn () => DropReason::query()->orderBy('name')->pluck('name', 'id'))->required()])
                        ->action(fn ($records, array $data) => $records->each(fn (JobMatch $record) => app(MatchService::class)->drop($record, $data['drop_reason_id']))),
                    BulkAction::make('remove')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.delete'))
                        ->label('Remove')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->delete()),
                ]),
            ]), 'matches');
    }
}
