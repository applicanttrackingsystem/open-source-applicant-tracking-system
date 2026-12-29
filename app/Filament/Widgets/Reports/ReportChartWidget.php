<?php

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Concerns\ResolvesReportData;
use App\Services\Reports\ReportCatalog;
use App\Support\Terminology;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Contracts\Support\Htmlable;

class ReportChartWidget extends ChartWidget
{
    use InteractsWithPageFilters, ResolvesReportData;

    protected static bool $isDiscovered = false;

    /** @var array<int, string> */
    protected const PALETTE = ['#1976D2', '#12A4DE', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#64748B', '#EC4899'];

    public string $variant = 'default';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        if ($this->slug !== '') {
            return ReportCatalog::reports()[$this->slug]['title'];
        }

        if ($this->report === 'candidates') {
            return match ($this->variant) {
                'by_source' => 'Candidates by source',
                'by_owner' => 'Sourced candidates by user',
                'source_over_time' => 'Candidates by source over time',
                default => 'Candidates created over time',
            };
        }

        return match ($this->report) {
            'candidates' => 'Candidates created over time',
            'hiring-performance' => 'Hiring funnel',
            'jobs' => 'Jobs by status',
            'leaderboard' => Terminology::text(':Placements by team member'),
            'sales' => Terminology::text(':Placements by :client'),
            default => null,
        };
    }

    protected function getType(): string
    {
        if ($this->slug !== '') {
            return $this->catalogResult()['chart']['type'] ?? 'bar';
        }

        if ($this->report === 'candidates' && in_array($this->variant, ['by_source', 'by_owner'], true)) {
            return 'doughnut';
        }

        return $this->report === 'jobs' ? 'doughnut' : 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): ?array
    {
        if ($this->slug !== '' && ($this->catalogResult()['chart']['stacked'] ?? false)) {
            return ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        if ($this->slug !== '') {
            $chart = $this->catalogResult()['chart'];
            $doughnut = ($chart['type'] ?? 'bar') === 'doughnut';
            $datasets = collect($chart['datasets'])->values()->map(fn (array $set, int $i) => $set + [
                'backgroundColor' => $doughnut
                    ? array_slice(array_merge(self::PALETTE, self::PALETTE, self::PALETTE), 0, max(1, count($set['data'])))
                    : self::PALETTE[$i % count(self::PALETTE)],
            ])->all();

            return ['datasets' => $datasets, 'labels' => $chart['labels']];
        }

        $data = $this->reportData();

        if ($this->report === 'candidates' && $this->variant === 'source_over_time') {
            $months = collect($data['source_by_month'])->flatMap(fn ($m) => array_keys($m))->unique()->sort()->values();

            return [
                'datasets' => collect($data['source_by_month'])->values()->map(fn ($m, $i) => [
                    'label' => array_keys($data['source_by_month'])[$i],
                    'data' => $months->map(fn ($month) => $m[$month] ?? 0)->all(),
                    'backgroundColor' => self::PALETTE[$i % count(self::PALETTE)],
                ])->all(),
                'labels' => $months->all(),
            ];
        }

        if ($this->report === 'candidates' && in_array($this->variant, ['by_source', 'by_owner'], true)) {
            $series = $this->variant === 'by_source' ? $data['by_source'] : $data['by_owner'];

            return [
                'datasets' => [['label' => $this->getHeading(), 'data' => array_values($series), 'backgroundColor' => array_slice(array_merge(self::PALETTE, self::PALETTE), 0, max(1, count($series)))]],
                'labels' => array_map(fn ($key) => $key ?: 'Unknown', array_keys($series)),
            ];
        }

        [$labels, $values] = match ($this->report) {
            'candidates' => [array_keys($data['by_month']), array_values($data['by_month'])],
            'hiring-performance' => [array_keys($data['funnel']), array_values($data['funnel'])],
            'jobs' => [array_map(fn ($s) => ucfirst(str_replace('_', ' ', (string) $s)), array_keys($data['by_status'])), array_values($data['by_status'])],
            'leaderboard' => [collect($data['rows'])->pluck('user')->all(), collect($data['rows'])->pluck('placements')->all()],
            'sales' => [collect($data['rows'])->pluck('client')->all(), collect($data['rows'])->pluck('placements')->all()],
            default => [[], []],
        };

        $colors = $this->report === 'jobs'
            ? array_slice(array_merge(self::PALETTE, self::PALETTE), 0, max(1, count($values)))
            : self::PALETTE[0];

        return [
            'datasets' => [['label' => $this->getHeading(), 'data' => $values, 'backgroundColor' => $colors]],
            'labels' => $labels,
        ];
    }
}
