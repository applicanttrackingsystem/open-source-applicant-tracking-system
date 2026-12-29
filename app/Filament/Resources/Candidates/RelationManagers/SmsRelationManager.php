<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Models\SmsMessage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SmsRelationManager extends RelationManager
{
    protected static string $relationship = 'smsMessages';

    protected static ?string $title = 'SMS';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('body')->label('Message')->wrap(),
            TextColumn::make('to_number')->label('To'),
            TextColumn::make('user.display_name')->label('Sent by')->placeholder('—'),
            TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'sent' ? 'success' : 'danger')->description(fn (SmsMessage $record): ?string => $record->error),
            TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
        ])->defaultSort('id', 'desc');
    }
}
