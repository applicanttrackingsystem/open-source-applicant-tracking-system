<?php

namespace App\Filament\Widgets;

use App\Models\Candidate;
use App\Models\JobMatch;
use App\Support\Terminology;
use Filament\Widgets\ChartWidget;

class AgencyPerformanceChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'My performance';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $id = auth()->id();

        return ['labels' => ['Created', 'Owned', 'Added to a job', 'Dropped', Terminology::placedWord()], 'datasets' => [['label' => 'Candidates', 'data' => [Candidate::where('created_by', $id)->count(), Candidate::where('owner_id', $id)->count(), JobMatch::where('owner_id', $id)->count(), JobMatch::where('owner_id', $id)->where('is_dropped', true)->count(), JobMatch::where('owner_id', $id)->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->count()], 'backgroundColor' => '#4769C8']]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
