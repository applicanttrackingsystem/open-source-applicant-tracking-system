<?php

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Concerns\ResolvesReportData;
use App\Support\Terminology;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters, ResolvesReportData;

    protected static bool $isDiscovered = false;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        if ($this->slug !== '') {
            return collect($this->catalogResult()['stats'])->map(fn ($value, $label) => Stat::make($label, $value))->values()->all();
        }

        $data = $this->reportData();

        return match ($this->report) {
            'candidates' => [
                Stat::make('Candidates created', $data['total']),
                Stat::make('Sources used', count($data['by_source'])),
            ],
            'hiring-performance' => [
                Stat::make('Candidates', $data['total']),
                Stat::make('Submitted', $data['submitted']),
                Stat::make('Interviews', $data['interviews']),
                Stat::make('Offers', $data['offers']),
                Stat::make(Terminology::placedWord(), $data['placed']),
                Stat::make('Average days to hire', $data['avg_days_to_hire']),
            ],
            'jobs' => [
                Stat::make('Jobs created', $data['total']),
                Stat::make('Open jobs', $data['open']->count()),
            ],
            'leaderboard' => [
                Stat::make('Team members', count($data['rows'])),
                Stat::make(Terminology::placements(), collect($data['rows'])->sum('placements')),
            ],
            'sales' => [
                Stat::make(Terminology::organizations(), count($data['rows'])),
                Stat::make(Terminology::placements(), collect($data['rows'])->sum('placements')),
                Stat::make(Terminology::text('Annual salary :placed'), number_format((float) collect($data['rows'])->sum('salary_value'))),
            ],
            default => [],
        };
    }
}
