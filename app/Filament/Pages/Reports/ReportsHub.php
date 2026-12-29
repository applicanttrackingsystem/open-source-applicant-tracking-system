<?php

namespace App\Filament\Pages\Reports;

use App\Support\FeatureFlags;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use LogicException;

class ReportsHub extends Page
{
    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('reports') && (bool) auth()->user()?->hasPermission('reports.view');
    }

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Setup & Insights';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $title = 'Reports';

    protected static ?string $slug = 'reports';

    public function content(Schema $schema): Schema
    {
        $reportPages = [
            'candidates' => ReportCandidates::class,
            'hiring-performance' => ReportHiringPerformance::class,
            'jobs' => ReportJobs::class,
            'leaderboard' => ReportLeaderboard::class,
            'sales' => ReportSales::class,
        ];

        return $schema
            ->components([
                Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema(collect($this->reports)
                        ->map(function (array $report, string $key) use ($reportPages): Section {
                            [$label, $description] = $report;
                            $reportPage = $reportPages[$key] ?? throw new LogicException("No page is configured for report [{$key}].");

                            return Section::make($label)
                                ->description($description)
                                ->schema([
                                    Actions::make([
                                        Action::make("open_{$key}")
                                            ->label('Open report')
                                            ->url($reportPage::getUrl())
                                            ->button(),
                                    ])->fullWidth(),
                                ]);
                        })
                        ->all()),
            ]);
    }

    public function getReportsProperty(): array
    {
        return Options::reports(Terminology::isAgency());
    }
}
