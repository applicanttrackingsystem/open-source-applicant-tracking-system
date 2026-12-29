<?php

namespace App\Filament\Widgets;

use App\Enums\JobStatus;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Support\Terminology;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KpiOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 2, 'lg' => 5];

    protected function getStats(): array
    {
        $openJobs = Job::query()->where('status', JobStatus::Active->value)->where('is_archived', false)->count();
        $candidates = Candidate::query()->where('created_at', '>=', now()->startOfMonth())->count();
        $interviews = Activity::query()->where('type', 'interview')->where('starts_at', '>=', now()->startOfMonth())->count();
        $offers = JobMatch::query()->where('is_dropped', false)->whereHas('stage', fn ($q) => $q->where('key_stage', 'offer'))->count();
        $placed = JobMatch::query()->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->where('is_dropped', false)->count();

        return [
            Stat::make('Open jobs', (string) $openJobs)
                ->url(JobResource::getUrl())
                ->description('Active now')
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('primary'),
            Stat::make('New candidates', (string) $candidates)
                ->url(CandidateResource::getUrl())
                ->description('This month')
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('info'),
            Stat::make('Interviews', (string) $interviews)
                ->description('This month')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('warning'),
            Stat::make('Offers', (string) $offers)
                ->description('Waiting for an answer')
                ->descriptionIcon('heroicon-m-document-check')
                ->color('info'),
            Stat::make(Terminology::placedWord(), (string) $placed)
                ->description('All time')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
        ];
    }
}
