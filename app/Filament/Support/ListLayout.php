<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\Width;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Livewire\Component;

/**
 * One toolbar for every list page: create, refresh and a "more" menu on the
 * left, search, filters and columns on the right.
 */
class ListLayout
{
    public static function apply(Table $table, string $entity): Table
    {
        $primary = [];
        $menu = [];

        foreach ($table->getHeaderActions() as $action) {
            if ($action instanceof ActionGroup) {
                // The board is reached from the Board / List switch in the page header.
                $menu = [...$menu, ...array_filter($action->getActions(), fn ($item) => ! in_array($item->getName(), ['board', 'jobBoard']))];
            } else {
                $primary[] = $action;
            }
        }

        $names = array_map(fn ($item) => $item->getName(), $menu);

        if (! in_array('export', $names)) {
            $menu[] = self::exportAction($entity);
        }

        if (array_key_exists('archived', $table->getFilters(withHidden: true))) {
            $menu[] = Action::make('viewArchived')
                ->label('View archived')
                ->icon('heroicon-o-archive-box')
                ->action(function (Component $livewire): void {
                    $livewire->tableFilters['archived']['value'] = 'archived';
                    $livewire->tableDeferredFilters['archived']['value'] = 'archived';
                    $livewire->resetPage();
                });
        }

        $bulk = $table->getToolbarActions();

        return $table
            ->headerActions([])
            ->toolbarActions([
                ...$primary,
                Action::make('refresh')->label('Refresh')->icon('heroicon-o-arrow-path')->color('gray')->outlined()->action(fn () => null),
                ...array_filter([SavedViews::menu($table)]),
                ActionGroup::make($menu)->label('More')->icon('heroicon-o-ellipsis-vertical')->iconButton()->color('gray'),
                ...$bulk,
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->filtersTriggerAction(fn (Action $action) => $action->button()->outlined()->label('Filters'))
            ->columnManagerTriggerAction(fn (Action $action) => $action->button()->outlined()->color('gray')->label('Edit columns'))
            ->columnManagerWidth(Width::Small)
            ->paginationPageOptions([20, 50, 100])
            ->defaultPaginationPageOption(20);
    }

    private static function exportAction(string $entity): Action
    {
        return Action::make('export')
            ->label('Export')
            ->icon('heroicon-o-arrow-down-tray')
            ->visible(fn () => (bool) auth()->user()?->hasPermission($entity.'.export'))
            ->action(function (Component $livewire) use ($entity) {
                $columns = array_filter(
                    $livewire->getTable()->getVisibleColumns(),
                    fn ($column) => filled($column->getLabel()),
                );
                $records = $livewire->getFilteredSortedTableQuery()->get();

                return response()->streamDownload(function () use ($columns, $records): void {
                    $output = fopen('php://output', 'w');
                    fputcsv($output, array_map(fn ($column) => strip_tags((string) $column->getLabel()), $columns), escape: '');

                    foreach ($records as $record) {
                        fputcsv($output, array_map(function ($column) use ($record): string {
                            $column->record($record);
                            $column->clearCachedState();

                            return self::cell($column->getState());
                        }, $columns), escape: '');
                    }

                    fclose($output);
                }, $entity.'-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
            });
    }

    private static function cell(mixed $state): string
    {
        $value = collect(is_iterable($state) ? $state : [$state])
            ->map(fn ($item) => $item instanceof \BackedEnum ? $item->value : (string) $item)
            ->implode(', ');

        // Stop spreadsheet apps from running a cell that looks like a formula.
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
