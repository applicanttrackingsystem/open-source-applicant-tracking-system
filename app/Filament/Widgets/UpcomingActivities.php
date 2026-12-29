<?php

namespace App\Filament\Widgets;

use App\Models\Activity;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingActivities extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'My activities (today and upcoming)';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Activity::query()
                    ->where('starts_at', '>=', now()->startOfDay())
                    ->orderBy('starts_at')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('title')->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('starts_at')->dateTime()->label('When'),
                TextColumn::make('priority')->badge()->color(fn ($state) => match ($state) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'gray',
                }),
            ])
            ->paginated(false);
    }
}
