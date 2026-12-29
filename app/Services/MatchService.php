<?php

namespace App\Services;

use App\Enums\EmploymentStatus;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use App\Models\MatchStageHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class MatchService
{
    public function __construct(protected HistoryLogger $history) {}

    /**
     * Add a candidate to a job. One match per candidate per job.
     */
    public function addToJob(int $candidateId, Job $job, ?User $actor = null): JobMatch
    {
        $actor ??= Auth::user();

        $stage = $job->firstStage();

        if (! $stage) {
            throw ValidationException::withMessages(['job_id' => 'This job has no pipeline stages.']);
        }

        if (JobMatch::query()->withoutGlobalScope(JobMatch::CLIENT_SCOPE)->where('candidate_id', $candidateId)->where('job_id', $job->id)->exists()) {
            throw ValidationException::withMessages([
                'candidate_id' => 'This candidate has already been added to this job.',
            ]);
        }

        $match = JobMatch::query()->create([
            'account_id' => $job->account_id,
            'candidate_id' => $candidateId,
            'job_id' => $job->id,
            'stage_id' => $stage->id,
            'owner_id' => $actor?->id ?? $job->owner_id,
        ]);

        $this->notifyJobOwner($match, $job, $actor);

        MatchStageHistory::query()->create([
            'match_id' => $match->id,
            'from_stage_id' => null,
            'to_stage_id' => $stage->id,
            'changed_by' => $actor?->id ?? $job->owner_id,
            'changed_at' => now(),
        ]);

        $this->history->log(
            $match,
            'added_to_job',
            sprintf('%s added %s to %s', $actor?->displayName() ?? 'System', $match->candidate?->full_name, $job->position_name),
            ['job_id' => $job->id, 'stage_id' => $stage->id],
            $actor,
        );

        return $match;
    }

    public function move(JobMatch $match, JobPipelineStage $stage, ?User $actor = null): JobMatch
    {
        $actor ??= Auth::user();
        $from = $match->stage;

        if ((int) $match->stage_id === (int) $stage->id) {
            return $match;
        }

        MatchStageHistory::query()->create([
            'match_id' => $match->id,
            'from_stage_id' => $from?->id,
            'to_stage_id' => $stage->id,
            'changed_by' => $actor?->id ?? $match->owner_id,
            'changed_at' => now(),
        ]);

        $match->stage_id = $stage->id;

        if ($stage->isPlaced() && blank($match->hired_at)) {
            $match->hired_at = now();
            $match->employment_status ??= EmploymentStatus::Hired;
        }

        $match->save();

        $this->history->log(
            $match,
            'moved',
            sprintf(
                '%s moved the candidate %s from %s to %s',
                $actor?->displayName() ?? 'System',
                $match->candidate?->full_name,
                $from?->name ?? 'none',
                $stage->name,
            ),
            ['from_stage_id' => $from?->id, 'to_stage_id' => $stage->id, 'job_id' => $match->job_id],
            $actor,
        );

        Notifier::send($match->job?->owner, 'stage_changes', 'Stage change on '.$match->job?->position_name, ($match->candidate?->full_name ?? 'A candidate').' moved to '.$stage->name.'.');

        return $match;
    }

    public function drop(JobMatch $match, int $dropReasonId, ?string $comment = null, ?User $actor = null): JobMatch
    {
        $actor ??= Auth::user();

        $match->forceFill([
            'is_dropped' => true,
            'drop_reason_id' => $dropReasonId,
            'dropped_at' => now(),
        ])->save();

        $this->history->log(
            $match,
            'dropped',
            sprintf(
                '%s dropped the candidate %s from %s',
                $actor?->displayName() ?? 'System',
                $match->candidate?->full_name,
                $match->job?->position_name,
            ),
            ['drop_reason_id' => $dropReasonId, 'comment' => $comment],
            $actor,
        );

        return $match;
    }

    public function restore(JobMatch $match, ?User $actor = null): JobMatch
    {
        $match->forceFill(['is_dropped' => false, 'dropped_at' => null, 'drop_reason_id' => null])->save();

        $this->history->log($match, 'restored', 'Restored the match to the pipeline', [], $actor);

        return $match;
    }

    private function notifyJobOwner(JobMatch $match, Job $job, ?User $actor): void
    {
        $owner = $job->owner;

        if (! $owner || $owner->id === $actor?->id) {
            return;
        }

        Notifier::send($owner, 'stage_changes', 'New candidate on '.$job->position_name, ($match->candidate?->full_name ?? 'A candidate').' was added to this job.');
    }
}
