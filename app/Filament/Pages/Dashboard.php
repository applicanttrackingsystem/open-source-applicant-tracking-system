<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AgencyJobsChart;
use App\Filament\Widgets\AgencyMyActivities;
use App\Filament\Widgets\AgencyNotifications;
use App\Filament\Widgets\AgencyPerformanceChart;
use App\Filament\Widgets\AgencyRecentActions;
use App\Filament\Widgets\AgencyTopPerformers;
use App\Filament\Widgets\HiringFunnelChart;
use App\Filament\Widgets\KpiOverview;
use App\Support\Onboarding as OnboardingState;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Home';

    protected static ?string $title = 'Home';

    protected static ?int $navigationSort = 1;

    protected static string $routePath = '/dashboard';

    public function mount(): void
    {
        $user = auth()->user();

        if ($user->account && $user->isAdmin() && ! OnboardingState::completed($user->account)) {
            $this->redirect(Onboarding::getUrl());
        }
    }

    public function content(Schema $schema): Schema
    {
        return $this->showsWelcome()
            ? $schema->components([View::make('filament.pages.welcome')])
            : parent::content($schema);
    }

    public function getHeading(): string|Htmlable
    {
        return $this->showsWelcome() ? '' : parent::getHeading();
    }

    public function dismissWelcome(): void
    {
        OnboardingState::save(auth()->user()->account, ['welcome_dismissed_at' => now()->toIso8601String()]);

        $this->redirect(static::getUrl());
    }

    protected function showsWelcome(): bool
    {
        $account = auth()->user()?->account;

        return $account !== null && OnboardingState::showWelcome($account);
    }

    public function getWidgets(): array
    {
        $all = [
            'numbers' => KpiOverview::class,
            'funnel' => HiringFunnelChart::class,
            'jobs' => AgencyJobsChart::class,
            'top_performers' => AgencyTopPerformers::class,
            'my_activities' => AgencyMyActivities::class,
            'recent_actions' => AgencyRecentActions::class,
            'performance' => AgencyPerformanceChart::class,
            'notifications' => AgencyNotifications::class,
        ];

        $enabled = auth()->user()?->account?->setting('dashboard.widgets');

        return is_array($enabled) ? array_values(array_intersect_key($all, array_flip($enabled))) : array_values($all);
    }
}
