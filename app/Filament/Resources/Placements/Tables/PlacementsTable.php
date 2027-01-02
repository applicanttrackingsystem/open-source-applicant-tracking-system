<?php

namespace App\Filament\Resources\Placements\Tables;

use App\Enums\EmploymentStatus;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\CandidateBulkActions;
use App\Filament\Support\ListLayout;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\User;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PlacementsTable
{
    public static function configure(Table $table): Table
    {
        $money = fn (string $column, string $label) => TextColumn::make("candidate.{$column}")
            ->label($label)
            ->money(fn (JobMatch $record) => $record->candidate?->{"{$column}_currency"} ?: 'USD')
            ->placeholder('—');
        $text = fn (string $column, string $label) => TextColumn::make("candidate.{$column}")->label($label)->placeholder('—');

        // A company tracks the person it now employs; an agency tracks the placement it made.
        $agency = Terminology::isAgency();
        $agencyOnly = fn (TextColumn $column): TextColumn => $column->toggleable(isToggledHiddenByDefault: ! $agency);
        $companyOnly = fn (TextColumn $column): TextColumn => $column->toggleable(isToggledHiddenByDefault: $agency);

        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['candidate.owner', 'job.organization', 'stage'])
                ->where('matches.is_dropped', false)
                ->whereHas('candidate')
                ->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed')))
            ->columns([
                TextColumn::make('candidate.full_name')
                    ->label('Candidate name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->url(fn (JobMatch $record) => CandidateResource::getUrl('view', ['record' => $record->candidate_id])),
                $text('reference', 'Candidate reference'),
                $text('location', 'Candidate location'),
                $companyOnly($text('current_position', 'Current position')),
                $companyOnly($text('current_company', 'Current company')),
                $agencyOnly(TextColumn::make('job.position_name')
                    ->label('Position name')
                    ->color('primary')
                    ->url(fn (JobMatch $record) => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null)),
                $agencyOnly(TextColumn::make('job.organization.name')->label(Terminology::organization())->placeholder('—')),
                $agencyOnly(TextColumn::make('employment_status')
                    ->label('Employment status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof EmploymentStatus ? $state->label() : $state)
                    ->placeholder('—')),
                $agencyOnly(TextColumn::make('hired_at')->label('Hired date')->date()->placeholder('—')->sortable()),
                $agencyOnly(TextColumn::make('start_date')->label('Start date')->date()->placeholder('—')->sortable()),
                $agencyOnly(TextColumn::make('probation_end_date')->label('Probation end date')->date()->placeholder('—')->sortable()),
                $agencyOnly(TextColumn::make('left_date')->label('Left date')->date()->placeholder('—')->sortable()),
                $companyOnly($text('notice_period', 'Notice period')->suffix(' days')),
                $companyOnly($money('current_salary', 'Current salary')),
                $companyOnly($money('expected_salary', 'Expected salary')),
                $companyOnly($text('owner.display_name', 'Candidate owner')),
                $companyOnly($text('created_at', 'Candidate created')->dateTime()),
                TextColumn::make('stage.name')->label('Match stage')->badge()->color('success')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('placement_status')
                    ->label(Terminology::text(':Placement status'))
                    ->options(['employee' => 'Employee', 'left' => 'Former employee'])
                    ->default('employee')
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'employee' => $query->where(fn (Builder $q) => $q->whereNull('left_date')->orWhereDate('left_date', '>', today())),
                        'left' => $query->whereDate('left_date', '<=', today()),
                        default => $query,
                    }),
                SelectFilter::make('employment_status')->label('Employment status')->options(EmploymentStatus::options()),
                SelectFilter::make('job_id')->label('Job')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id')),
                SelectFilter::make('owner')
                    ->label('Candidate owner')
                    ->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()]))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q->whereHas('candidate', fn (Builder $c) => $c->where('owner_id', $id)))),
                SelectFilter::make('source')
                    ->options(Options::sources())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $source) => $q->whereHas('candidate', fn (Builder $c) => $c->where('source', $source)))),
                QueryBuilder::make('conditions')->label('Conditions')->constraints([
                    DateConstraint::make('hired_at')->label('Hired date'),
                    DateConstraint::make('start_date')->label('Start date'),
                    DateConstraint::make('probation_end_date')->label('Probation end date'),
                    DateConstraint::make('left_date')->label('Left date'),
                ]),
            ])
            ->defaultSort('hired_at', 'desc')
            ->emptyStateIcon('heroicon-o-check-badge')
            ->emptyStateHeading('No '.strtolower(Terminology::placement()).' to show')
            ->emptyStateDescription('People appear here once a candidate reaches the hired stage of a job. Check the filters if you expected someone.')
            ->recordActions([
                Action::make('viewCandidate')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->url(fn (JobMatch $record) => CandidateResource::getUrl('view', ['record' => $record->candidate_id])),
                ActionGroup::make([
                    Action::make('details')
                        ->label('Edit '.strtolower(Terminology::placement()).' details')
                        ->icon('heroicon-o-pencil-square')
                        ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('placements.edit'))
                        ->modalHeading(fn (JobMatch $record) => $record->candidate?->full_name.' — '.Terminology::placement().' Details')
                        ->fillForm(fn (JobMatch $record) => [
                            'employment_status' => $record->employment_status?->value,
                            'hired_at' => $record->hired_at,
                            'start_date' => $record->start_date,
                            'probation_end_date' => $record->probation_end_date,
                            'left_date' => $record->left_date,
                        ])
                        ->schema([
                            Select::make('employment_status')->label('Employment status')->options(EmploymentStatus::options())->native(false),
                            DateTimePicker::make('hired_at')->label('Hired at')->required(),
                            DatePicker::make('start_date')->label('Start date'),
                            DatePicker::make('probation_end_date')->label('Probation end date')->afterOrEqual('start_date'),
                            DatePicker::make('left_date')->label('Left date')->afterOrEqual('start_date'),
                        ])
                        ->action(fn (JobMatch $record, array $data) => $record->forceFill($data)->save()),
                ])->icon('heroicon-o-ellipsis-vertical')->label(''),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make(CandidateBulkActions::make(
                    fn (Collection $records) => Candidate::query()->whereKey($records->pluck('candidate_id'))->get(),
                )),
            ]), 'matches');
    }
}
