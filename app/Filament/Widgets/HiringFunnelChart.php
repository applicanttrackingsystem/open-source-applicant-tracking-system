<?php

namespace App\Filament\Widgets;

use App\Models\JobMatch;
use App\Models\JobPipelineStage;
use Filament\Widgets\ChartWidget;

class HiringFunnelChart extends ChartWidget
{
    protected ?string $heading = 'Hiring funnel';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $stages = JobPipelineStage::query()->orderBy('position')->get();
        $counts = JobMatch::query()
            ->where('is_dropped', false)
            ->selectRaw('stage_id, count(*) as total')
            ->groupBy('stage_id')
            ->pluck('total', 'stage_id');

        return [
            'datasets' => [
                [
                    'label' => 'Candidates',
                    'data' => $stages->map(fn (JobPipelineStage $stage) => (int) ($counts[$stage->id] ?? 0))->all(),
                    'backgroundColor' => '#1976D2',
                ],
            ],
            'labels' => $stages->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['ticks' => ['precision' => 0]]],
        ];
    }
}
