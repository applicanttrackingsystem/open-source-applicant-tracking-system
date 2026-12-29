<?php

namespace App\Filament\Support;

use App\Models\SavedView;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/** Keeps a list's filters, search, order and columns under a name. */
class SavedViews
{
    /** @return Builder<SavedView> own views, and those shared with everybody */
    private static function mine(string $page): Builder
    {
        return SavedView::query()->where('page', $page)
            ->where(fn (Builder $query) => $query->where('owner_id', auth()->id())->orWhereJsonContains('shared_with', 'everyone'))
            ->orderBy('name');
    }

    public static function menu(Table $table): ?ActionGroup
    {
        $livewire = $table->getLivewire();

        if (! $livewire instanceof ListRecords) {
            return null;
        }

        $page = mb_substr(class_basename($livewire), 0, 30);
        $views = self::mine($page)->limit(30)->get();

        return ActionGroup::make([
            ...$views->map(fn (SavedView $view) => Action::make("savedView{$view->id}")->label($view->name)
                ->icon($view->owner_id === auth()->id() ? 'heroicon-o-bookmark' : 'heroicon-o-users')
                ->action(fn (Component $livewire) => self::apply($livewire, self::mine($page)->findOrFail($view->id))))->all(),
            Action::make('saveView')->label('Save this view')->icon('heroicon-o-plus')->modalWidth('md')
                ->modalDescription('Keeps the filters, search, order and columns you have now. Using a name again replaces that view.')
                ->schema([
                    TextInput::make('name')->required()->maxLength(100),
                    Toggle::make('shared')->label('Share with everyone in the account'),
                ])
                ->action(function (Component $livewire, array $data) use ($page): void {
                    SavedView::query()->updateOrCreate(['owner_id' => auth()->id(), 'page' => $page, 'name' => $data['name']], [
                        'filter_json' => ['filters' => $livewire->tableFilters, 'search' => $livewire->tableSearch, 'sort' => $livewire->tableSort],
                        'column_json' => $livewire->tableColumns,
                        'shared_with' => $data['shared'] ? ['everyone'] : [],
                    ]);
                    Notification::make()->title('View saved')->success()->send();
                }),
            Action::make('deleteViews')->label('Delete views')->icon('heroicon-o-trash')->color('danger')->modalWidth('md')
                ->visible($views->contains('owner_id', auth()->id()))
                ->schema([CheckboxList::make('views')->label('Your views')->required()->options($views->where('owner_id', auth()->id())->pluck('name', 'id'))])
                ->action(function (array $data) use ($page): void {
                    SavedView::query()->where('page', $page)->where('owner_id', auth()->id())->whereKey($data['views'])->delete();
                    Notification::make()->title('Views deleted')->success()->send();
                }),
        ])->label('Views')->icon('heroicon-o-bookmark')->button()->outlined()->color('gray');
    }

    public static function apply(Component $livewire, SavedView $view): void
    {
        $saved = $view->filter_json;
        $livewire->tableFilters = $saved['filters'] ?? [];
        $livewire->getTableFiltersForm()->fill($livewire->tableFilters);
        $livewire->tableDeferredFilters = $livewire->tableFilters;
        $livewire->tableSearch = $saved['search'] ?? '';
        $livewire->tableSort = $saved['sort'] ?? null;

        if (filled($view->column_json)) {
            // Columns may have been added or removed since; keep only what still exists.
            $now = collect($livewire->getDefaultTableColumnState())->keyBy('name');
            $kept = collect($view->column_json)->filter(fn (array $column): bool => $now->has($column['name'] ?? null))
                ->map(fn (array $column): array => ['isToggled' => (bool) ($column['isToggled'] ?? true)] + $now[$column['name']]);
            $livewire->applyTableColumnManager([...$kept->values()->all(), ...$now->except($kept->pluck('name')->all())->values()->all()]);
        }

        $livewire->resetPage();
    }
}
