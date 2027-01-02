<?php

namespace App\Filament\Resources\Jobs\Tables;

use App\Enums\JobStatus;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use App\Filament\Support\ListLayout;
use App\Models\Job;
use App\Models\JobTemplate;
use App\Models\Organization;
use App\Models\User;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\NumberConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JobsTable
{
    public static function configure(Table $table): Table
    {
        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->with(['organization', 'owner', 'team', 'matches.stage']))
            ->columns([
                TextColumn::make('position_name')
                    ->label('Position name')
                    ->searchable(['position_name', 'reference'])
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),
                TextColumn::make('organization.name')
                    ->label('Job '.mb_strtolower(Terminology::organization()))
                    ->icon('heroicon-m-building-office')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('priority')->formatStateUsing(fn ($state): string => Job::PRIORITIES[$state] ?? '')->badge()->color('warning')->placeholder('—')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')->placeholder('—')->toggleable(),
                TextColumn::make('headcount')
                    ->label('Headcount')
                    ->formatStateUsing(fn (Job $record): string => $record->matches->whereNotNull('hired_at')->count().' - '.$record->headcount),
                TextColumn::make('job_stage')->label('Job stage')->state(fn (Job $record): ?string => $record->furthestStage()?->name)->placeholder('—'),
                TextColumn::make('min_salary')->label('Minimum salary')->formatStateUsing(fn ($state, Job $record) => number_format((float) $state).' '.$record->currency)->placeholder('Negotiable'),
                TextColumn::make('max_salary')->label('Maximum salary')->formatStateUsing(fn ($state, Job $record) => number_format((float) $state).' '.$record->currency)->placeholder('Negotiable'),
                TextColumn::make('owner.display_name')->label('Job owner')->icon('heroicon-m-user-circle')->color('primary')->toggleable(),
                TextColumn::make('team.name')->label('Job team')->icon('heroicon-m-user-circle')->color('primary')->listWithLineBreaks()->toggleable(),
                SelectColumn::make('status')
                    ->label('Job status')
                    ->options(JobStatus::options())
                    ->selectablePlaceholder(false)
                    ->afterStateUpdated(fn ($record, $state) => $record->update(['status' => $state])),
                TextColumn::make('created_at')->label('Job created date')->date()->sortable(),
            ])
            ->filters([
                QueryBuilder::make('conditions')->label('Add condition')->constraints([
                    TextConstraint::make('position_name')->label('Position name'),
                    TextConstraint::make('location'),
                    NumberConstraint::make('headcount'),
                    NumberConstraint::make('min_salary')->label('Minimum salary'),
                    NumberConstraint::make('max_salary')->label('Maximum salary'),
                    NumberConstraint::make('priority'),
                    DateConstraint::make('created_at')->label('Created date'),
                ])->columnSpanFull(),
                SelectFilter::make('status')->options(JobStatus::options()),
                SelectFilter::make('organization_id')
                    ->label(Terminology::organization())
                    ->options(fn () => Organization::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('owner_id')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])),
                SelectFilter::make('contract_type')->label('Contract type')->options(Options::contractTypes()),
                SelectFilter::make('location')->options(fn () => Job::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location', 'location')),
                SelectFilter::make('archived')
                    ->label('Archived')
                    ->options(['active' => 'Active', 'archived' => 'Archived'])
                    ->default('active')
                    ->query(fn ($query, array $state) => match ($state['value'] ?? 'active') {
                        'archived' => $query->where('jobs.is_archived', true),
                        'active' => $query->where('jobs.is_archived', false),
                        default => $query,
                    }),
                Filter::make('open_date')
                    ->form([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('open_date', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('open_date', '<=', $date))),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-briefcase')
            ->emptyStateHeading('You have not created any jobs yet')
            ->emptyStateDescription('A job is an open position. Create one to add candidates to it and publish it on your career page.')
            ->headerActions([
                self::createAction(),
                ActionGroup::make([
                    Action::make('jobBoard')->label('Board view')->icon('heroicon-o-squares-2x2')->url(JobResource::getUrl('board')),
                ])->label('')->icon('heroicon-o-ellipsis-vertical'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->url(fn (Job $record) => JobResource::getUrl('view', ['record' => $record])),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('duplicate')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.create'))
                        ->label('Duplicate')
                        ->icon('heroicon-o-document-duplicate')
                        ->requiresConfirmation()
                        ->action(function (Job $record) {
                            $copy = $record->replicate(['reference']);
                            $copy->reference = null;
                            $copy->position_name = $record->position_name.' (copy)';
                            $copy->status = JobStatus::Planning;
                            $copy->is_published = false;
                            $copy->created_by = auth()->id();
                            $copy->owner_id = auth()->id();
                            $copy->save();
                        }),
                    Action::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.edit'))
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->requiresConfirmation()
                        ->action(fn (Job $record) => $record->forceFill(['is_archived' => true])->save()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.edit'))
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each(fn (Job $record) => $record->forceFill(['is_archived' => true])->save())),
                    BulkAction::make('owner')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.transfer'))
                        ->label('Edit owner')
                        ->form([Select::make('owner_id')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))->required()])
                        ->action(fn ($records, array $data) => $records->each(fn (Job $record) => $record->forceFill(['owner_id' => $data['owner_id']])->save())),
                ]),
            ]), 'jobs');
    }

    public static function createAction(): Action
    {
        return Action::make('createJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.create'))
            ->label('Create Job')
            ->icon('heroicon-o-plus')
            ->color('primary')
            ->modalHeading('Create Job')
            ->modalDescription('Begin with an empty job or reuse a saved job template.')
            ->modalWidth('md')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cancel')
            ->extraModalFooterActions([
                Action::make('completeForm')
                    ->label('Complete a form')
                    ->icon('heroicon-o-document-text')
                    ->modalHeading('Create Job')
                    ->modalDescription('A job is a new opening. After creating it you can add candidates and publish it.')
                    ->modalSubmitActionLabel('Continue')
                    ->modalWidth('2xl')
                    ->schema(fn (): array => JobForm::quickCreate())
                    ->action(function (array $data) {
                        $job = JobForm::createFromQuick($data);

                        return redirect(JobResource::getUrl('view', ['record' => $job]));
                    }),
                Action::make('useTemplate')
                    ->label('Use a template')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->schema([
                        Select::make('template')
                            ->label('Template')
                            ->options(fn () => JobTemplate::query()->orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->native(false)
                            ->helperText(fn () => JobTemplate::query()->exists() ? null : 'No templates yet. Create one in Administration > Job templates.'),
                    ])
                    ->action(fn (array $data) => redirect(JobResource::getUrl('create', ['template' => $data['template']]))),
            ]);
    }
}
