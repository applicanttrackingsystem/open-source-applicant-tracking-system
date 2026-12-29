<?php

namespace App\Filament\Pages\Reports;

use App\Services\Reports\ReportCatalog;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * A report category: lists its reports, grouped, each linking to the viewer.
 */
abstract class ReportCategoryPage extends Page
{
    protected static string $category = 'candidates';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('reports') && (bool) auth()->user()?->hasPermission('reports.view');
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'reports/'.static::$category;
    }

    public function getTitle(): string
    {
        return ReportCatalog::categories()[static::$category]['label'].' reports';
    }

    public function getBreadcrumbs(): array
    {
        return [ReportsHub::getUrl() => 'Reports', $this->getTitle()];
    }

    public function content(Schema $schema): Schema
    {
        $groups = collect(ReportCatalog::reports())
            ->filter(fn (array $report) => $report['category'] === static::$category)
            ->groupBy('group');

        return $schema->components(
            $groups->map(fn ($reports, string $group) => Section::make($group)
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema(
                        $reports->map(fn (array $report, string $slug) => Section::make($report['title'])
                            ->description($report['description'])
                            ->schema([
                                Actions::make([
                                    Action::make(Str::slug($slug))->label('Open report')->url(ReportViewer::getUrl(['category' => static::$category, 'report' => $slug]))->button(),
                                ])->fullWidth(),
                            ])
                        )->values()->all()
                    ),
                ])
            )->values()->all()
        );
    }
}
