<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\SetAccountContext;
use App\Http\Middleware\TrackRecentVisits;
use App\Support\Terminology;
use Asignua\FilamentKanban\KanbanPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('')
            ->login()
            ->passwordReset()
            ->profile()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn (): string => auth()->check() ? view('filament.hooks.quick-create', ['items' => [
                ['label' => 'Create candidate', 'icon' => 'heroicon-o-user-plus', 'url' => CandidateResource::getUrl('create')],
                ['label' => 'Create job', 'icon' => 'heroicon-o-briefcase', 'url' => JobResource::getUrl('create')],
                ['label' => 'Create '.mb_strtolower(Terminology::organization()), 'icon' => 'heroicon-o-building-office', 'url' => OrganizationResource::getUrl('create')],
                ['label' => 'Contacts', 'icon' => 'heroicon-o-identification', 'url' => ContactResource::getUrl()],
                ['label' => 'Activities', 'icon' => 'heroicon-o-calendar-days', 'url' => ActivityResource::getUrl()],
            ]])->render() : '')
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn (): string => auth()->check() ? view('filament.hooks.recent-visits', [
                'visits' => session(TrackRecentVisits::SESSION_KEY, []),
            ])->render() : '')
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->brandName('Open ATS')
            ->font('Roboto')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->defaultThemeMode(ThemeMode::Light)
            ->readOnlyRelationManagersOnResourceViewPagesByDefault(false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->plugin(KanbanPlugin::make())
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Recruiting')
                    ->collapsible(false),
                NavigationGroup::make()
                    ->label('Setup & Insights')
                    ->collapsible(false),
            ])
            ->navigationItems([
                NavigationItem::make('Candidates List')
                    ->icon('heroicon-o-list-bullet')
                    ->parentItem('Candidates')
                    ->sort(1)
                    ->url(fn (): string => CandidateResource::getUrl('index'))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.app.resources.candidates.*')),
            ])
            ->colors([
                'primary' => [
                    50 => '#EEF5FD',
                    100 => '#D9E9FA',
                    200 => '#B3D3F5',
                    300 => '#7FB5EE',
                    400 => '#4A97E6',
                    500 => '#2584E0',
                    600 => '#1976D2',
                    700 => '#1565B8',
                    800 => '#12559B',
                    900 => '#0F457E',
                    950 => '#0A2D52',
                ],
                'gray' => Color::Slate,
                'info' => [
                    50 => '#EFF9FF',
                    100 => '#DFF3FE',
                    200 => '#B8E8FD',
                    300 => '#7DD6FA',
                    400 => '#36BDF5',
                    500 => '#12A4DE',
                    600 => '#078AC2',
                    700 => '#06709E',
                    800 => '#095B7E',
                    900 => '#0B4A66',
                    950 => '#062E40',
                ],
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Red,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->globalSearch()
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->maxContentWidth('full')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                TrackRecentVisits::class,
            ])
            // Persistent, so it also runs when a button is clicked.
            ->middleware([SetAccountContext::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
