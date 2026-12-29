<?php

namespace App\Filament\Widgets;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\User;
use App\Support\Terminology;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AgencyTopPerformers extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Top performers';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $team = User::query()
            ->where('account_id', auth()->user()->account_id)
            ->where('is_active', true)
            ->select('users.*')
            ->addSelect([
                'placed_count' => $this->owned(JobMatch::query())->where('is_dropped', false)->whereHas('stage', fn (Builder $query) => $query->where('key_stage', 'placed')),
                'candidates_count' => $this->owned(Candidate::query()),
                'jobs_count' => $this->owned(Job::query()),
            ])
            ->orderByDesc('placed_count')
            ->orderByDesc('candidates_count')
            ->limit(5);

        return $table->query($team)->columns([
            TextColumn::make('display_name')->label('Team member')->weight('bold')->state(fn (User $record): string => $record->displayName()),
            TextColumn::make('placed_count')->label(Terminology::text(':Placements')),
            TextColumn::make('candidates_count')->label('Candidates'),
            TextColumn::make('jobs_count')->label('Jobs'),
        ])->paginated(false);
    }

    private function owned(Builder $records): Builder
    {
        return $records->selectRaw('count(*)')->whereColumn($records->getModel()->qualifyColumn('owner_id'), 'users.id');
    }
}
