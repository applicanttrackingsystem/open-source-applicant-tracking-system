<?php

namespace App\Filament\Widgets;

use App\Models\Activity;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AgencyMyActivities extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'My activities';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $mine = Activity::query()
            ->where('starts_at', '>=', now()->startOfDay())
            ->where('status', 'open')
            ->where(fn (Builder $query) => $query->where('created_by', auth()->id())
                ->orWhereHas('assignees', fn (Builder $query) => $query->whereKey(auth()->id())))
            ->orderBy('starts_at')
            ->limit(5);

        return $table->query($mine)->columns([TextColumn::make('title')->weight('bold'), TextColumn::make('type')->badge(), TextColumn::make('starts_at')->dateTime()->label('When'), TextColumn::make('priority')->badge()->color(fn (?string $state): string => ['high' => 'danger', 'medium' => 'warning'][$state] ?? 'gray')])->paginated(false);
    }
}
