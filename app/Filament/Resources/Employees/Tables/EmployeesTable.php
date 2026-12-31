<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Enums\EmploymentStatus;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ListLayout;
use App\Models\Job;
use App\Models\JobMatch;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return ListLayout::apply($table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['candidate', 'job.organization', 'stage'])
                ->where('matches.is_dropped', false)
                ->whereHas('candidate')
                ->whereHas('stage', fn (Builder $q) => $q->where('key_stage', 'placed')))
            ->columns([
                TextColumn::make('candidate.full_name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->url(fn (JobMatch $record) => CandidateResource::getUrl('view', ['record' => $record->candidate_id])),
                TextColumn::make('candidate.reference')->label('Reference')->placeholder('—'),
                TextColumn::make('job.position_name')
                    ->label('Role')
                    ->color('primary')
                    ->placeholder('—')
                    ->url(fn (JobMatch $record) => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null),
                TextColumn::make('job.organization.name')->label(Terminology::organization())->placeholder('—'),
                TextColumn::make('candidate.location')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('employment_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof EmploymentStatus ? $state->label() : $state)
                    ->placeholder('—'),
                TextColumn::make('start_date')->label('Start date')->date()->placeholder('—')->sortable(),
                TextColumn::make('probation_end_date')->label('Probation ends')->date()->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('hired_at')->label('Hired')->date()->placeholder('—')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Who to show')
                    ->options(['current' => 'Current employees', 'former' => 'Former employees', 'all' => 'Everyone placed'])
                    ->default('current')
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? 'current') {
                        'current' => $query->where(fn (Builder $q) => $q->whereNull('left_date')->orWhereDate('left_date', '>', today())),
                        'former' => $query->whereDate('left_date', '<=', today()),
                        default => $query,
                    }),
                SelectFilter::make('employment_status')->label('Employment status')->options(EmploymentStatus::options()),
                SelectFilter::make('job_id')->label('Role')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id')),
            ])
            ->defaultSort('start_date', 'desc')
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('No employees to show')
            ->emptyStateDescription('People appear here once a candidate reaches the hired stage of a job.')
            ->recordActions([
                Action::make('viewCandidate')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->url(fn (JobMatch $record) => CandidateResource::getUrl('view', ['record' => $record->candidate_id])),
            ], position: RecordActionsPosition::BeforeColumns), 'employees');
    }
}
