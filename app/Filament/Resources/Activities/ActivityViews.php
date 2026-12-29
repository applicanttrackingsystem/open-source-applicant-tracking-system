<?php

namespace App\Filament\Resources\Activities;

use Filament\Actions\Action;

/** The Day / Week / Month / List buttons of the activity pages. */
class ActivityViews
{
    /** @return array<int, Action> */
    public static function actions(string $current): array
    {
        return collect(['day' => ['Day', 'heroicon-o-queue-list'], 'week' => ['Week', 'heroicon-o-view-columns'], 'month' => ['Month', 'heroicon-o-calendar'], 'list' => ['List', 'heroicon-o-list-bullet']])
            ->map(fn (array $view, string $mode) => Action::make('view_'.$mode)
                ->label($view[0])
                ->icon($view[1])
                ->color($mode === $current ? 'primary' : 'gray')
                ->outlined($mode !== $current)
                ->url($mode === 'list' ? ActivityResource::getUrl() : ActivityResource::getUrl('calendar', ['mode' => $mode])))
            ->values()
            ->all();
    }
}
