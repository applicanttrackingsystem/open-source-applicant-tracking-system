<?php

namespace App\Filament\Resources\Jobs\Actions;

use App\Filament\Resources\Candidates\Actions\CreateCandidateActions;
use App\Models\Candidate;
use App\Models\Job;
use App\Services\MatchService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;

/** Add an existing candidate to a job, or create one on the spot. */
class AddCandidateAction
{
    /** @param Closure(): Job $job */
    public static function make(Closure $job): Action
    {
        return Action::make('addCandidate')
            ->label('Add Candidate')
            ->icon('heroicon-o-plus')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
            ->schema([
                Select::make('candidate_id')
                    ->label('Existing candidate')
                    ->options(fn () => Candidate::query()->orderBy('full_name')->limit(500)->get()->mapWithKeys(fn (Candidate $c) => [$c->id => $c->full_name.' — '.($c->email ?? 'no email')]))
                    ->searchable()
                    ->required(),
            ])
            ->action(fn (array $data) => app(MatchService::class)->addToJob((int) $data['candidate_id'], $job()))
            ->modalSubmitActionLabel('Add to job')
            ->modalDescription('Pick someone already in your database, or create new candidates below.')
            ->extraModalFooterActions(CreateCandidateActions::options($job));
    }
}
