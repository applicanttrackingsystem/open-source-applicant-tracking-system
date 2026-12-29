<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Widgets\Reports\ReportChartWidget;
use App\Filament\Widgets\Reports\ReportStatsWidget;
use App\Filament\Widgets\Reports\ReportTableWidget;
use App\Support\FeatureFlags;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

abstract class BaseReport extends Dashboard
{
    use HasFiltersForm;

    protected static string $reportKey = 'candidates';

    protected static ?string $slug = null;

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('reports') && (bool) auth()->user()?->hasPermission('reports.view');
    }

    public function mount(): void
    {
        $this->filters = [
            'from' => $this->filters['from'] ?? now()->startOfYear()->toDateString(),
            'until' => $this->filters['until'] ?? now()->toDateString(),
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                DatePicker::make('from')->label('From')->native(false),
                DatePicker::make('until')->label('Until')->native(false),
            ]),
        ]);
    }

    public function getWidgets(): array
    {
        $charts = static::$reportKey === 'candidates'
            ? array_map(fn (string $variant) => ReportChartWidget::make(['report' => 'candidates', 'variant' => $variant]), ['default', 'by_source', 'by_owner', 'source_over_time'])
            : [ReportChartWidget::make(['report' => static::$reportKey])];

        return [
            ReportStatsWidget::make(['report' => static::$reportKey]),
            ...$charts,
            ReportTableWidget::make(['report' => static::$reportKey]),
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }

    public function getBreadcrumbs(): array
    {
        return [
            ReportsHub::getUrl() => 'Reports',
            $this->getTitle(),
        ];
    }

    public static function getRoutePath(Panel $panel): string
    {
        return '/reports/'.static::$reportKey;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
