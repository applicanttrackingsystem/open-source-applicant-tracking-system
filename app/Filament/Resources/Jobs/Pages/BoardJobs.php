<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Enums\JobStatus;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Tables\JobsTable;
use App\Filament\Support\ViewSwitch;
use App\Models\Job;
use App\Models\JobPipeline;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;

/** Jobs placed under the furthest pipeline stage their candidates have reached. */
class BoardJobs extends Page
{
    protected static string $resource = JobResource::class;

    protected string $view = 'filament.resources.jobs.board';

    public ?int $pipelineId = null;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(JobResource::canViewAny(), 403);

        $this->pipelineId = JobPipeline::default()?->id;
    }

    public function getTitle(): string
    {
        return 'Jobs';
    }

    public function createJobAction(): Action
    {
        return JobsTable::createAction()->visible(fn (): bool => JobResource::canCreate());
    }

    public function setStatus(int $jobId, string $status): void
    {
        $job = Job::query()->findOrFail($jobId);
        abort_unless(JobResource::canEdit($job), 403);

        $job->update(['status' => JobStatus::from($status)]);
    }

    /** @return array<string, Collection<int, Job>> column title => jobs */
    public function columns(): array
    {
        $pipeline = JobPipeline::query()->find($this->pipelineId);
        $jobs = Job::query()
            ->where('is_archived', false)
            ->where('pipeline_id', $this->pipelineId)
            ->when($this->search !== '', fn ($query) => $query->where('position_name', 'like', "%{$this->search}%"))
            ->with(['organization', 'owner', 'matches.stage'])
            ->latest()
            ->limit(300)
            ->get()
            ->groupBy(fn (Job $job) => $job->furthestStage()?->id ?? 0);

        $columns = ['Jobs without candidates' => $jobs->get(0, collect())];

        foreach ($pipeline?->stages->sortBy('position') ?? [] as $stage) {
            $columns[$stage->name] = $jobs->get($stage->id, collect());
        }

        return $columns;
    }

    protected function getHeaderActions(): array
    {
        return ViewSwitch::actions(JobResource::class, 'board');
    }
}
