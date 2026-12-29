<?php

namespace App\Filament\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Notifications\DatabaseNotification;

class AgencyNotifications extends TableWidget
{
    protected static ?int $sort = 8;

    protected static ?string $heading = 'Notifications';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table->query(DatabaseNotification::query()->whereMorphedTo('notifiable', auth()->user())->whereNull('read_at')->latest()->limit(5))->columns([
            TextColumn::make('data.title')->label('')->default('New notification')->description(fn (DatabaseNotification $record) => data_get($record->data, 'body')),
        ])->paginated(false)->emptyStateHeading("You don't have any notifications.")->emptyStateDescription('Our alert system will let you know immediately once you receive a notification.');
    }
}
