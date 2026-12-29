<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\ActivityViews;
use App\Filament\Resources\Activities\CalendarSync;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageActivities extends ManageRecords
{
    protected static string $resource = ActivityResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [CalendarSync::action(), ...ActivityViews::actions('list')];
    }

    public function getTabs(): array
    {
        $open = fn (Builder $query) => $query->where('status', '!=', 'completed');

        return [
            'upcoming' => Tab::make('Upcoming')->modifyQueryUsing(fn (Builder $query) => $open($query)->where('starts_at', '>=', today())),
            'past_due' => Tab::make('Past due')->modifyQueryUsing(fn (Builder $query) => $open($query)->where('starts_at', '<', today())),
            'done' => Tab::make('Done')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed')),
            'all' => Tab::make('All'),
        ];
    }
}
