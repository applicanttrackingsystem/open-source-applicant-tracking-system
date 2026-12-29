<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Filament\Resources\Jobs\JobResource;
use App\Models\Job;
use App\Models\JobMatch;
use App\Services\MatchService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;

class BoardJobCandidates extends Page
{
    protected static string $resource = JobResource::class;

    protected string $view = 'filament.resources.jobs.pages.board-job-candidates';

    public Job $record;

    public function mount(Job|int|string $record): void
    {
        $this->record = $record instanceof Job
            ? $record->loadMissing('pipeline.stages')
            : Job::query()->with(['pipeline.stages'])->findOrFail($record);

        abort_unless(JobResource::canView($this->record), 403);
    }

    public function getTitle(): string
    {
        return $this->record->position_name.' — pipeline';
    }

    public function getBreadcrumbs(): array
    {
        return [
            JobResource::getUrl('index') => 'Jobs',
            JobResource::getUrl('view', ['record' => $this->record]) => $this->record->position_name,
            'Board',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('List view')
                ->icon('heroicon-o-list-bullet')
                ->url(fn () => JobResource::getUrl('view', ['record' => $this->record])),
        ];
    }

    public function move(int $matchId, int $stageId): void
    {
        abort_unless((bool) auth()->user()?->hasPermission('matches.edit'), 403);

        $match = JobMatch::query()->where('job_id', $this->record->id)->findOrFail($matchId);
        $stage = $this->record->stages()->firstWhere('id', $stageId);

        if ($stage) {
            app(MatchService::class)->move($match, $stage);
        }
    }

    public function getStages()
    {
        return $this->record->pipeline?->stages ?? collect();
    }

    public function getMatches()
    {
        return JobMatch::query()
            ->with(['candidate', 'stage'])
            ->where('job_id', $this->record->id)
            ->where('is_dropped', false)
            ->get()
            ->groupBy('stage_id');
    }
}
