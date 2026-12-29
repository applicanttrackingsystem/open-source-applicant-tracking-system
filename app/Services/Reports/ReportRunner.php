<?php

namespace App\Services\Reports;

use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Note;
use App\Models\Organization;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Terminology;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportRunner
{
    private const STAGE_ORDER = ['none' => 0, 'submitted' => 1, 'interview' => 2, 'offer' => 3, 'placed' => 4];

    /** @var array<int, string>|null */
    private ?array $names = null;

    public function __construct(private Carbon $from, private Carbon $until) {}

    /**
     * @return array<string, mixed>
     */
    public function run(string $slug): array
    {
        return match ($slug) {
            'candidates-created' => $this->monthly($this->candidates(), fn ($c) => $c->created_at, 'Candidates created'),
            'candidates-by-source' => $this->counts($this->candidates(), fn ($c) => $c->source ?: 'Unknown', 'Source'),
            'candidates-by-application-channel' => $this->counts($this->applied(), fn ($c) => $this->channel($c), 'Channel'),
            'candidates-by-sourcing-channel' => $this->counts($this->sourced(), fn ($c) => $this->channel($c), 'Channel'),
            'candidates-by-referrer' => $this->counts($this->candidates()->filter(fn ($c) => filled($c->referrer_name)), fn ($c) => $c->referrer_name, 'Referrer'),
            'sourced-candidates-by-user' => $this->counts($this->candidates(), fn ($c) => $this->userName($c->created_by), 'User'),
            'candidates-source-over-time' => $this->stackedMonthly($this->candidates(), fn ($c) => $c->source ?: 'Unknown', fn ($c) => $c->created_at),
            'applied-candidates-over-time-by-application-channel' => $this->stackedMonthly($this->applied(), fn ($c) => $this->channel($c), fn ($c) => $c->created_at),
            'sourced-candidates-over-time-by-sourcing-channel' => $this->stackedMonthly($this->sourced(), fn ($c) => $this->channel($c), fn ($c) => $c->created_at),
            'referred-candidates-over-time-by-referrer' => $this->stackedMonthly($this->candidates()->filter(fn ($c) => filled($c->referrer_name)), fn ($c) => $c->referrer_name, fn ($c) => $c->created_at),
            'sourced-candidates-over-time-by-user' => $this->stackedMonthly($this->candidates(), fn ($c) => $this->userName($c->created_by), fn ($c) => $c->created_at),

            'placements-made' => $this->monthly(JobMatch::query()->whereBetween('hired_at', [$this->from, $this->until])->get(), fn ($m) => $m->hired_at, 'Hires made'),
            'matches-created' => $this->monthly($this->matches(), fn ($m) => $m->created_at, 'Matches created'),
            'resumes-created' => $this->monthly(Attachment::query()->where('kind', 'resume')->whereBetween('uploaded_at', [$this->from, $this->until])->get(), fn ($a) => $a->uploaded_at, 'Resumes added'),
            'recruitment-funnel' => $this->funnel(),
            'recruitment-performance-by-owner' => $this->stageTable($this->matches(), fn ($m) => $this->userName($m->owner_id), 'Match owner'),
            'recruitment-performance-by-job' => $this->stageTable($this->matches(), fn ($m) => $m->job?->position_name ?? 'Unknown', 'Job'),
            'key-stage-table' => $this->stageTable($this->matches(), fn ($m) => $m->job?->position_name ?? 'Unknown', 'Job'),
            'submitted-to-interview-ratio' => $this->ratio('submitted', 'interview'),
            'interview-to-offer-ratio' => $this->ratio('interview', 'offer'),
            'offer-to-placement-ratio' => $this->ratio('offer', 'placed'),
            'submitted-to-placement-ratio' => $this->ratio('submitted', 'placed'),
            'added-to-submitted-ratio' => $this->ratio('none', 'submitted'),
            'added-to-placement-ratio' => $this->ratio('none', 'placed'),
            'application-channel-performance' => $this->sourcePerformance(fn ($c) => $this->channel($c), 'Channel', applied: true),
            'sourcing-channel-performance' => $this->sourcePerformance(fn ($c) => $this->channel($c), 'Channel', applied: false),
            'referrer-performance' => $this->sourcePerformance(fn ($c) => $c->referrer_name ?: null, 'Referrer'),
            'sourced-candidates-performance-by-user' => $this->sourcePerformance(fn ($c) => $this->userName($c->created_by), 'User'),
            'avg-time-to-placement' => $this->timeToPlacement(),
            'dropped-candidates-by-reason' => $this->counts($this->dropped(), fn ($m) => $m->dropReason?->name ?? 'No reason', 'Reason'),
            'drop-reasons-over-time' => $this->stackedMonthly($this->dropped(), fn ($m) => $m->dropReason?->name ?? 'No reason', fn ($m) => $m->dropped_at ?? $m->updated_at),
            'drop-reasons-by-stage' => $this->stackedBy($this->dropped(), fn ($m) => $m->dropReason?->name ?? 'No reason', fn ($m) => $m->stage?->name ?? 'Unknown'),

            'jobs-by-status' => $this->counts($this->jobs(), fn ($j) => $this->statusName($j), 'Status'),
            'job-table-by-organization' => $this->groupedStatuses($this->jobs(), fn ($j) => $j->organization?->name ?? 'Unknown', 'Name'),

            'candidates-created-by-user' => $this->counts($this->candidates(), fn ($c) => $this->userName($c->created_by), 'User'),
            'candidates-owned-by-user' => $this->counts(Candidate::query()->get(), fn ($c) => $this->userName($c->owner_id), 'User'),
            'matches-by-user' => $this->counts($this->matches(), fn ($m) => $this->userName($m->owner_id), 'User'),
            'placements-by-user' => $this->counts($this->matches()->filter(fn ($m) => $m->stage?->isPlaced()), fn ($m) => $this->userName($m->owner_id), 'User'),
            'dropped-candidates-by-user' => $this->counts($this->dropped(), fn ($m) => $this->userName($m->owner_id), 'User'),
            'activity' => $this->activityByUser(),
            'candidates-most-advanced-stage-by-user' => $this->mostAdvanced(),
            'job-status-by-user' => $this->groupedStatuses($this->jobs(), fn ($j) => $this->userName($j->owner_id), 'User'),
            'interview-ratio-by-source' => $this->reachRatio(fn ($c) => $c->source ?: 'Unknown', 'Source', 2),
            'interview-ratio-by-application-channel' => $this->reachRatio(fn ($c) => $this->channel($c), 'Channel', 2, applied: true),
            'interview-ratio-by-sourcing-channel' => $this->reachRatio(fn ($c) => $this->channel($c), 'Channel', 2, applied: false),
            'interview-ratio-by-referrer' => $this->reachRatio(fn ($c) => $c->referrer_name, 'Referrer', 2),
            'placement-ratio-by-source' => $this->reachRatio(fn ($c) => $c->source ?: 'Unknown', 'Source', 4),
            'placement-ratio-by-application-channel' => $this->reachRatio(fn ($c) => $this->channel($c), 'Channel', 4, applied: true),
            'placement-ratio-by-sourcing-channel' => $this->reachRatio(fn ($c) => $this->channel($c), 'Channel', 4, applied: false),
            'placement-ratio-by-referrer' => $this->reachRatio(fn ($c) => $c->referrer_name, 'Referrer', 4),

            'clients-by-stage' => $this->counts($this->clients(), fn ($o) => $o->stage?->name ?? 'No stage', 'Stage'),
            'clients-by-user' => $this->clientsByUser(),
            'placements-by-client' => $this->placementsByClient(),
            default => abort(404),
        };
    }

    private function candidates(): Collection
    {
        return Candidate::query()->whereBetween('created_at', [$this->from, $this->until])->get();
    }

    private function applied(): Collection
    {
        return $this->candidates()->filter(fn ($c) => JobMatch::query()->where('candidate_id', $c->id)->exists());
    }

    private function sourced(): Collection
    {
        return $this->candidates()->reject(fn ($c) => JobMatch::query()->where('candidate_id', $c->id)->exists());
    }

    private function matches(): Collection
    {
        return JobMatch::query()->with(['stage', 'job', 'dropReason', 'candidate'])->whereBetween('created_at', [$this->from, $this->until])->get();
    }

    private function dropped(): Collection
    {
        return $this->matches()->filter(fn ($m) => $m->is_dropped);
    }

    private function jobs(): Collection
    {
        return Job::query()->with('organization')->whereBetween('created_at', [$this->from, $this->until])->get();
    }

    private function clients(): Collection
    {
        return Organization::query()->with('stage')->whereBetween('created_at', [$this->from, $this->until])->get();
    }

    private function clientsByUser(): array
    {
        $clients = $this->clients();
        $stages = $clients->map(fn ($o) => $o->stage?->name ?? 'No stage')->unique()->values();
        $rows = $clients->groupBy(fn ($o) => $this->userName($o->owner_id))->map(fn ($items, $label) => ['label' => $label, 'total' => $items->count()]
            + $stages->mapWithKeys(fn ($s) => [$s => $items->filter(fn ($o) => ($o->stage?->name ?? 'No stage') === $s)->count()])->all())->sortByDesc('total')->values();

        return $this->result(
            ['Total' => $clients->count(), 'Users' => $rows->count()],
            ['type' => 'bar', 'stacked' => true, 'labels' => $rows->pluck('label')->all(), 'datasets' => $stages->map(fn ($s) => ['label' => $s, 'data' => $rows->pluck($s)->all()])->all()],
            ['label' => 'User', 'total' => 'Total'] + $stages->mapWithKeys(fn ($s) => [$s => $s])->all(),
            $rows->all(),
        );
    }

    private function placementsByClient(): array
    {
        $rows = collect(app(ReportService::class)->sales($this->from, $this->until))->map(fn (array $row) => ['label' => $row['client'], 'jobs' => $row['jobs'], 'hires' => $row['placements'], 'salary' => $row['salary_value']])->values();

        return $this->result(
            ['Hires' => $rows->sum('hires')],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Hires', 'data' => $rows->pluck('hires')->all()]]],
            ['label' => Terminology::organization(), 'jobs' => 'Jobs', 'hires' => 'Hires', 'salary' => 'Annual salary placed'],
            $rows->all(),
        );
    }

    /** Of the matches of each group's candidates, the share that reached a stage. */
    private function reachRatio(callable $key, string $dimension, int $rank, ?bool $applied = null): array
    {
        $candidates = $this->candidates()->keyBy('id');
        $matched = JobMatch::query()->with('stage')->whereIn('candidate_id', $candidates->keys())->get()->groupBy('candidate_id');

        if ($applied !== null) {
            $candidates = $candidates->filter(fn ($c) => $matched->has($c->id) === $applied);
        }

        $rows = $candidates->groupBy(fn ($c) => (string) $key($c))->reject(fn ($group, $label) => $label === '')->map(function ($group, $label) use ($matched, $rank) {
            $matches = $group->flatMap(fn ($c) => $matched->get($c->id, collect()));
            $reached = $matches->filter(fn ($m) => $this->stageRank($m) >= $rank)->count();

            return ['label' => $label, 'matches' => $matches->count(), 'reached' => $reached, 'ratio' => $matches->count() ? round($reached / $matches->count() * 100, 1) : 0];
        })->sortByDesc('ratio')->values();

        return $this->result(
            ['Matches' => $rows->sum('matches'), 'Reached' => $rows->sum('reached')],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Ratio %', 'data' => $rows->pluck('ratio')->all()]]],
            ['label' => $dimension, 'matches' => 'Matches', 'reached' => $rank === 4 ? 'Hired' : 'Interviewed', 'ratio' => 'Ratio %'],
            $rows->all(),
        );
    }

    private function statusName(Job $job): string
    {
        $status = $job->status;

        return $status instanceof \BackedEnum ? $status->value : (string) $status;
    }

    private function channel(Candidate $candidate): string
    {
        return $candidate->medium ?: ($candidate->detailed_source ?: ($candidate->source ?: 'Unknown'));
    }

    private function userName(?int $id): string
    {
        // Kept on this run only, so one account's names never reach another's report.
        $this->names ??= User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])->all();

        return $id ? ($this->names[$id] ?? 'Unknown') : 'Unassigned';
    }

    private function stageRank(JobMatch $match): int
    {
        return self::STAGE_ORDER[$match->stage?->key_stage?->value ?? 'none'] ?? 0;
    }

    private function months(Collection $items, callable $date): array
    {
        return $items->map(fn ($i) => $date($i))->filter()->map(fn ($d) => $d->format('Y-m'))->unique()->sort()->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function result(array $stats, ?array $chart, array $columns, array $rows): array
    {
        return ['stats' => $stats, 'chart' => $chart, 'table' => ['columns' => $columns, 'rows' => $rows]];
    }

    private function monthly(Collection $items, callable $date, string $label): array
    {
        $counts = $items->filter(fn ($i) => $date($i))->groupBy(fn ($i) => $date($i)->format('Y-m'))->map->count()->sortKeys();

        return $this->result(
            [$label => $items->count()],
            ['type' => 'bar', 'labels' => $counts->keys()->all(), 'datasets' => [['label' => $label, 'data' => $counts->values()->all()]]],
            ['label' => 'Month', 'value' => $label],
            $counts->map(fn ($n, $month) => ['label' => $month, 'value' => $n])->values()->all(),
        );
    }

    private function counts(Collection $items, callable $key, string $dimension): array
    {
        $counts = $items->groupBy(fn ($i) => (string) ($key($i) ?? 'Unknown'))->map->count()->sortDesc();

        return $this->result(
            ['Total' => $items->count(), 'Groups' => $counts->count()],
            ['type' => 'doughnut', 'labels' => $counts->keys()->all(), 'datasets' => [['label' => $dimension, 'data' => $counts->values()->all()]]],
            ['label' => $dimension, 'value' => 'Count'],
            $counts->map(fn ($n, $label) => ['label' => $label, 'value' => $n])->values()->all(),
        );
    }

    private function stackedMonthly(Collection $items, callable $series, callable $date): array
    {
        $months = $this->months($items, $date);
        $bySeries = $items->filter(fn ($i) => $date($i))->groupBy(fn ($i) => (string) ($series($i) ?? 'Unknown'));

        $datasets = $bySeries->map(fn ($group, $label) => [
            'label' => $label,
            'data' => collect($months)->map(fn ($m) => $group->filter(fn ($i) => $date($i)->format('Y-m') === $m)->count())->all(),
        ])->values()->all();

        $rows = collect($months)->map(fn ($m, $idx) => ['label' => $m] + collect($datasets)->mapWithKeys(fn ($d) => [$d['label'] => $d['data'][$idx]])->all())->all();
        $columns = ['label' => 'Month'] + collect($datasets)->mapWithKeys(fn ($d) => [$d['label'] => $d['label']])->all();

        return $this->result(['Total' => $items->count()], ['type' => 'bar', 'stacked' => true, 'labels' => $months, 'datasets' => $datasets], $columns, $rows);
    }

    private function stackedBy(Collection $items, callable $series, callable $category): array
    {
        $labels = $items->map($category)->unique()->values()->all();
        $datasets = $items->groupBy(fn ($i) => (string) $series($i))->map(fn ($group, $label) => [
            'label' => $label,
            'data' => collect($labels)->map(fn ($c) => $group->filter(fn ($i) => $category($i) === $c)->count())->all(),
        ])->values()->all();

        $rows = collect($labels)->map(fn ($c, $idx) => ['label' => $c] + collect($datasets)->mapWithKeys(fn ($d) => [$d['label'] => $d['data'][$idx]])->all())->all();
        $columns = ['label' => 'Stage'] + collect($datasets)->mapWithKeys(fn ($d) => [$d['label'] => $d['label']])->all();

        return $this->result(['Dropped' => $items->count()], ['type' => 'bar', 'stacked' => true, 'labels' => $labels, 'datasets' => $datasets], $columns, $rows);
    }

    private function funnel(): array
    {
        $matches = $this->matches()->reject(fn ($m) => $m->is_dropped);
        $steps = ['Added' => 0, 'Submitted' => 1, 'Interview' => 2, 'Offer' => 3, 'Placed' => 4];
        $counts = collect($steps)->map(fn ($rank) => $matches->filter(fn ($m) => $this->stageRank($m) >= $rank)->count());

        return $this->result(
            ['Matches' => $matches->count(), 'Placed' => $counts['Placed']],
            ['type' => 'bar', 'labels' => $counts->keys()->all(), 'datasets' => [['label' => 'Matches', 'data' => $counts->values()->all()]]],
            ['label' => 'Stage', 'value' => 'Matches'],
            $counts->map(fn ($n, $label) => ['label' => $label, 'value' => $n])->values()->all(),
        );
    }

    private function stageTable(Collection $matches, callable $group, string $dimension): array
    {
        $rows = $matches->groupBy(fn ($m) => (string) $group($m))->map(fn ($items, $label) => [
            'label' => $label,
            'added' => $items->count(),
            'submitted' => $items->filter(fn ($m) => $this->stageRank($m) >= 1)->count(),
            'interview' => $items->filter(fn ($m) => $this->stageRank($m) >= 2)->count(),
            'offer' => $items->filter(fn ($m) => $this->stageRank($m) >= 3)->count(),
            'placed' => $items->filter(fn ($m) => $this->stageRank($m) >= 4)->count(),
            'dropped' => $items->filter(fn ($m) => $m->is_dropped)->count(),
        ])->sortByDesc('added')->values();

        return $this->result(
            ['Matches' => $matches->count(), 'Groups' => $rows->count()],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [
                ['label' => 'Added', 'data' => $rows->pluck('added')->all()],
                ['label' => 'Placed', 'data' => $rows->pluck('placed')->all()],
            ]],
            ['label' => $dimension, 'added' => 'Added', 'submitted' => 'Submitted', 'interview' => 'Interview', 'offer' => 'Offer', 'placed' => 'Placed', 'dropped' => 'Dropped'],
            $rows->all(),
        );
    }

    private function ratio(string $from, string $to): array
    {
        $matches = $this->matches()->reject(fn ($m) => $m->is_dropped);
        $den = $matches->filter(fn ($m) => $this->stageRank($m) >= self::STAGE_ORDER[$from])->count();
        $num = $matches->filter(fn ($m) => $this->stageRank($m) >= self::STAGE_ORDER[$to])->count();
        $pct = $den > 0 ? round($num / $den * 100, 1) : 0;
        $fromLabel = $from === 'none' ? 'Added' : ucfirst($from);
        $toLabel = ucfirst($to);

        return $this->result(
            ['Ratio' => $pct.'%', $fromLabel => $den, $toLabel => $num],
            ['type' => 'bar', 'labels' => [$fromLabel, $toLabel], 'datasets' => [['label' => 'Matches', 'data' => [$den, $num]]]],
            ['label' => 'Stage', 'value' => 'Matches'],
            [['label' => $fromLabel, 'value' => $den], ['label' => $toLabel, 'value' => $num], ['label' => 'Ratio', 'value' => $pct.'%']],
        );
    }

    private function sourcePerformance(callable $key, string $dimension, ?bool $applied = null): array
    {
        $candidates = $this->candidates();
        $matched = JobMatch::query()->with('stage')->get()->groupBy('candidate_id');

        if ($applied !== null) {
            $candidates = $candidates->filter(fn ($c) => $matched->has($c->id) === $applied);
        }

        $rows = $candidates->groupBy(fn ($c) => (string) ($key($c) ?? ''))->reject(fn ($g, $k) => $k === '')->map(function ($group, $label) use ($matched) {
            $matches = $group->flatMap(fn ($c) => $matched->get($c->id, collect()));
            $placed = $matches->filter(fn ($m) => $m->stage?->isPlaced())->count();

            return ['label' => $label, 'candidates' => $group->count(), 'matches' => $matches->count(), 'placed' => $placed, 'rate' => $matches->count() ? round($placed / $matches->count() * 100, 1).'%' : '0%'];
        })->sortByDesc('matches')->values();

        return $this->result(
            ['Candidates' => $rows->sum('candidates'), 'Hires' => $rows->sum('placed')],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Matches', 'data' => $rows->pluck('matches')->all()], ['label' => 'Hires', 'data' => $rows->pluck('placed')->all()]]],
            ['label' => $dimension, 'candidates' => 'Candidates', 'matches' => 'Matches', 'placed' => 'Hires', 'rate' => 'Hire rate'],
            $rows->all(),
        );
    }

    private function timeToPlacement(): array
    {
        $hired = JobMatch::query()->with('job')->whereNotNull('hired_at')->whereBetween('hired_at', [$this->from, $this->until])->get();
        $rows = $hired->groupBy(fn ($m) => $m->job?->position_name ?? 'Unknown')->map(fn ($items, $label) => [
            'label' => $label,
            'hires' => $items->count(),
            'days' => round($items->avg(fn ($m) => max(0, $m->created_at->diffInDays($m->hired_at, false))), 1),
        ])->sortBy('days')->values();
        $overall = $hired->isEmpty() ? 0 : round($hired->avg(fn ($m) => max(0, $m->created_at->diffInDays($m->hired_at, false))), 1);

        return $this->result(
            ['Average days' => $overall, 'Hires' => $hired->count()],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Days to hire', 'data' => $rows->pluck('days')->all()]]],
            ['label' => 'Job', 'hires' => 'Hires', 'days' => 'Average days'],
            $rows->all(),
        );
    }

    private function groupedStatuses(Collection $jobs, callable $group, string $dimension): array
    {
        $statuses = $jobs->map(fn ($j) => $this->statusName($j))->unique()->sort()->values();
        $rows = $jobs->groupBy(fn ($j) => (string) $group($j))->map(fn ($items, $label) => ['label' => $label, 'total' => $items->count()] + $statuses->mapWithKeys(fn ($s) => [$s => $items->filter(fn ($j) => $this->statusName($j) === $s)->count()])->all())->sortByDesc('total')->values();

        return $this->result(
            ['Jobs' => $jobs->count(), 'Groups' => $rows->count()],
            ['type' => 'bar', 'stacked' => true, 'labels' => $rows->pluck('label')->all(), 'datasets' => $statuses->map(fn ($s) => ['label' => ucfirst($s), 'data' => $rows->pluck($s)->all()])->all()],
            ['label' => $dimension, 'total' => 'Total'] + $statuses->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all(),
            $rows->all(),
        );
    }

    private function activityByUser(): array
    {
        $users = User::query()->get();
        $range = [$this->from, $this->until];
        $rows = $users->map(fn (User $u) => [
            'label' => $u->displayName(),
            'activities' => Activity::query()->where('created_by', $u->id)->whereBetween('created_at', $range)->count(),
            'notes' => Note::query()->where('created_by', $u->id)->whereBetween('created_at', $range)->count(),
            'attachments' => Attachment::query()->where('uploaded_by', $u->id)->whereBetween('uploaded_at', $range)->count(),
        ])->sortByDesc('activities')->values();

        return $this->result(
            ['Activities' => $rows->sum('activities'), 'Notes' => $rows->sum('notes'), 'Attachments' => $rows->sum('attachments')],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Activities', 'data' => $rows->pluck('activities')->all()], ['label' => 'Notes', 'data' => $rows->pluck('notes')->all()], ['label' => 'Attachments', 'data' => $rows->pluck('attachments')->all()]]],
            ['label' => 'User', 'activities' => 'Activities', 'notes' => 'Notes', 'attachments' => 'Attachments'],
            $rows->all(),
        );
    }

    private function mostAdvanced(): array
    {
        $names = array_flip(self::STAGE_ORDER);
        $rows = $this->matches()->groupBy(fn ($m) => $this->userName($m->owner_id))->map(function ($items, $label) use ($names) {
            $best = $items->max(fn ($m) => $this->stageRank($m)) ?? 0;

            return ['label' => $label, 'matches' => $items->count(), 'stage' => ucfirst($names[$best] === 'none' ? 'added' : $names[$best]), 'rank' => $best];
        })->sortByDesc('rank')->values();

        return $this->result(
            ['Users' => $rows->count(), 'Matches' => $rows->sum('matches')],
            ['type' => 'bar', 'labels' => $rows->pluck('label')->all(), 'datasets' => [['label' => 'Furthest stage (0 added, 4 placed)', 'data' => $rows->pluck('rank')->all()]]],
            ['label' => 'User', 'matches' => 'Matches', 'stage' => 'Furthest stage'],
            $rows->all(),
        );
    }
}
