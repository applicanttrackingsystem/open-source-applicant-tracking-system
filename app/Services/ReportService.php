<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;

class ReportService
{
    public function candidates(Carbon $from, Carbon $until): array
    {
        $query = Candidate::query()->whereBetween('created_at', [$from, $until]);

        $bySource = (clone $query)->selectRaw('source, count(*) as total')->groupBy('source')->orderByDesc('total')->pluck('total', 'source');
        $byMonth = (clone $query)->pluck('created_at')
            ->groupBy(fn ($date) => $date->format('Y-m'))
            ->map(fn ($items) => $items->count())
            ->sortKeys()
            ->all();

        $byOwner = (clone $query)->with('owner')->get()
            ->groupBy(fn ($candidate) => $candidate->owner?->displayName() ?? 'Unassigned')
            ->map(fn ($items) => $items->count())
            ->sortDesc()
            ->all();

        $sourceByMonth = (clone $query)->get(['source', 'created_at'])
            ->groupBy(fn ($candidate) => $candidate->source ?: 'Unknown')
            ->map(fn ($items) => $items->groupBy(fn ($c) => $c->created_at->format('Y-m'))->map(fn ($g) => $g->count())->all())
            ->all();

        return [
            'total' => (clone $query)->count(),
            'by_source' => $bySource->all(),
            'by_owner' => $byOwner,
            'source_by_month' => $sourceByMonth,
            'by_month' => $byMonth,
            'rows' => (clone $query)->latest()->limit(15)->get(),
        ];
    }

    public function hiring(Carbon $from, Carbon $until): array
    {
        $matches = JobMatch::query()->whereBetween('created_at', [$from, $until])->where('is_dropped', false)->get();
        $stages = JobPipelineStage::query()->orderBy('position')->get();

        $counts = [];
        foreach ($stages as $stage) {
            $counts[$stage->name] = JobMatch::query()
                ->where('stage_id', $stage->id)
                ->whereBetween('created_at', [$from, $until])
                ->count();
        }

        $placed = $matches->filter(fn (JobMatch $m) => $m->stage?->isPlaced())->count();
        $submitted = $matches->filter(fn (JobMatch $m) => in_array($m->stage?->key_stage?->value, ['submitted', 'interview', 'offer', 'placed'], true))->count();
        $interviews = $matches->filter(fn (JobMatch $m) => in_array($m->stage?->key_stage?->value, ['interview', 'offer', 'placed'], true))->count();
        $offers = $matches->filter(fn (JobMatch $m) => in_array($m->stage?->key_stage?->value, ['offer', 'placed'], true))->count();

        $hired = JobMatch::query()
            ->whereNotNull('hired_at')
            ->whereBetween('hired_at', [$from, $until])
            ->get();

        $avgDays = $hired->isEmpty()
            ? 0
            : round($hired->avg(fn (JobMatch $m) => max(0, $m->created_at?->diffInDays($m->hired_at, false) ?? 0)), 1);

        return [
            'total' => $matches->count(),
            'submitted' => $submitted,
            'interviews' => $interviews,
            'offers' => $offers,
            'placed' => $placed,
            'avg_days_to_hire' => $avgDays,
            'stages' => $counts,
            'funnel' => [
                'Candidates' => $matches->count(),
                'Submitted' => $submitted,
                'Interviews' => $interviews,
                'Offers' => $offers,
                'Placed' => $placed,
            ],
        ];
    }

    public function jobs(Carbon $from, Carbon $until): array
    {
        $query = Job::query()->whereBetween('created_at', [$from, $until]);

        $byStatus = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $open = Job::query()->where('status', 'active')->where('is_archived', false)->with('organization')->get();

        return [
            'total' => (clone $query)->count(),
            'by_status' => $byStatus->all(),
            'open' => $open,
            'aging' => $open->sortBy(fn (Job $job) => $job->open_date ?? $job->created_at)->take(15),
        ];
    }

    public function leaderboard(Carbon $from, Carbon $until): array
    {
        $users = User::query()->where('account_id', auth()->user()->account_id)->get();

        return $users->map(function (User $user) use ($from, $until) {
            $candidates = Candidate::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->count();
            $matches = JobMatch::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->count();
            $interviews = Activity::query()->where('type', 'interview')->where('created_by', $user->id)->whereBetween('starts_at', [$from, $until])->count();
            $placed = JobMatch::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->count();

            return [
                'user' => $user->displayName(),
                'candidates' => $candidates,
                'matches' => $matches,
                'interviews' => $interviews,
                'placements' => $placed,
            ];
        })->sortByDesc('placements')->values()->all();
    }

    public function sales(Carbon $from, Carbon $until): array
    {
        return Organization::query()
            ->withCount(['jobs'])
            ->get()
            ->map(function (Organization $organization) use ($from, $until) {
                $matches = JobMatch::query()
                    ->whereHas('job', fn ($q) => $q->where('organization_id', $organization->id))
                    ->whereBetween('created_at', [$from, $until])
                    ->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))
                    ->with('job')
                    ->get();

                return [
                    'client' => $organization->name,
                    'jobs' => $organization->jobs_count,
                    'placements' => $matches->count(),
                    'salary_value' => (float) $matches->sum(fn (JobMatch $m) => (float) ($m->job?->max_salary ?? 0)),
                ];
            })
            ->sortByDesc('placements')
            ->values()
            ->all();
    }
}
