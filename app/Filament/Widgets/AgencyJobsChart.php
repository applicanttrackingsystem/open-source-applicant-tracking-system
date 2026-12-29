<?php

namespace App\Filament\Widgets;

use App\Enums\JobStatus;
use App\Models\Job;
use Filament\Widgets\ChartWidget;

class AgencyJobsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'My jobs';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '350px';

    protected function getData(): array
    {
        return ['labels' => ['Active', 'Inactive'], 'datasets' => [['data' => [Job::where('owner_id', auth()->id())->where('status', JobStatus::Active->value)->where('is_archived', false)->count(), Job::where('owner_id', auth()->id())->where(fn ($q) => $q->where('status', '!=', JobStatus::Active->value)->orWhere('is_archived', true))->count()], 'backgroundColor' => ['#1976D2', '#D1D5DB']]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
