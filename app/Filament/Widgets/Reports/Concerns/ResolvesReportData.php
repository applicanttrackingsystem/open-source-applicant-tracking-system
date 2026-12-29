<?php

namespace App\Filament\Widgets\Reports\Concerns;

use App\Services\Reports\ReportCatalog;
use App\Services\ReportService;
use Illuminate\Support\Carbon;

trait ResolvesReportData
{
    public string $report = 'candidates';

    public string $slug = '';

    /**
     * @return array<string, mixed>
     */
    protected function catalogResult(): array
    {
        $from = ! empty($this->pageFilters['from']) ? Carbon::parse($this->pageFilters['from'])->startOfDay() : now()->startOfYear();
        $until = ! empty($this->pageFilters['until']) ? Carbon::parse($this->pageFilters['until'])->endOfDay() : now()->endOfDay();

        return ReportCatalog::run($this->slug, $from, $until);
    }

    /**
     * @return array<string, mixed>
     */
    protected function reportData(): array
    {
        $from = ! empty($this->pageFilters['from']) ? Carbon::parse($this->pageFilters['from'])->startOfDay() : now()->startOfYear();
        $until = ! empty($this->pageFilters['until']) ? Carbon::parse($this->pageFilters['until'])->endOfDay() : now()->endOfDay();
        $service = app(ReportService::class);

        return match ($this->report) {
            'candidates' => $service->candidates($from, $until),
            'hiring-performance' => $service->hiring($from, $until),
            'jobs' => $service->jobs($from, $until),
            'leaderboard' => ['rows' => $service->leaderboard($from, $until)],
            'sales' => ['rows' => $service->sales($from, $until)],
            default => [],
        };
    }
}
