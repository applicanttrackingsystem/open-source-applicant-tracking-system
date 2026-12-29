<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Widgets\Reports\ReportChartWidget;
use App\Filament\Widgets\Reports\ReportStatsWidget;
use App\Filament\Widgets\Reports\ReportTableWidget;
use App\Services\Reports\ReportCatalog;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Panel;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One report from the catalog, with the shared date-range filter.
 */
class ReportViewer extends BaseReport
{
    public string $report = '';

    public string $category = '';

    public static function getRoutePath(Panel $panel): string
    {
        return '/reports/{category}/{report}';
    }

    public function mount(string $category = '', string $report = ''): void
    {
        $definition = ReportCatalog::reports()[$report] ?? null;
        abort_unless($definition && $definition['category'] === $category, 404);
        abort_if($category === 'sales' && ! Terminology::isAgency(), 404);

        $this->category = $category;
        $this->report = $report;
        parent::mount();
    }

    public function getTitle(): string
    {
        return ReportCatalog::reports()[$this->report]['title'] ?? 'Report';
    }

    public function getBreadcrumbs(): array
    {
        $categories = ReportCatalog::categories();

        return [
            ReportsHub::getUrl() => 'Reports',
            url('/reports/'.$this->category) => $categories[$this->category]['label'] ?? 'Reports',
            $this->getTitle(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->download()),
        ];
    }

    private function download(): StreamedResponse
    {
        $from = Carbon::parse($this->filters['from'] ?? now()->startOfYear())->startOfDay();
        $until = Carbon::parse($this->filters['until'] ?? now())->endOfDay();
        $table = ReportCatalog::run($this->report, $from, $until)['table'];

        // Stop spreadsheet apps from running a cell that looks like a formula.
        $safe = fn ($value): string => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;

        return response()->streamDownload(function () use ($table, $safe): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, array_map($safe, array_values($table['columns'])), escape: '');

            foreach ($table['rows'] as $row) {
                fputcsv($output, array_map(fn ($key) => $safe($row[$key] ?? 0), array_keys($table['columns'])), escape: '');
            }

            fclose($output);
        }, $this->report.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function getWidgets(): array
    {
        return [
            ReportStatsWidget::make(['report' => 'catalog', 'slug' => $this->report]),
            ReportChartWidget::make(['report' => 'catalog', 'slug' => $this->report]),
            ReportTableWidget::make(['report' => 'catalog', 'slug' => $this->report]),
        ];
    }
}
