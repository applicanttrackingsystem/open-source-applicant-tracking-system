<?php

namespace App\Filament\Support;

use Filament\Actions\Action;

/** The Board / List buttons shown beside a page title. */
class ViewSwitch
{
    /**
     * @param  class-string  $resource
     * @return array<int, Action>
     */
    public static function actions(string $resource, string $current): array
    {
        return collect(['board' => ['Board', 'heroicon-o-view-columns'], 'index' => ['List', 'heroicon-o-list-bullet']])
            ->map(fn (array $view, string $page) => Action::make('view_'.$page)
                ->label($view[0])
                ->icon($view[1])
                ->color($page === $current ? 'primary' : 'gray')
                ->outlined($page !== $current)
                ->url($resource::getUrl($page)))
            ->values()
            ->all();
    }
}
