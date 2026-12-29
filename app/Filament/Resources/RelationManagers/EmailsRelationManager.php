<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmailsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'emails';

    protected static ?string $title = 'Inbox';

    public function getTabs(): array
    {
        return [
            'inbox' => Tab::make('Inbox')->icon('heroicon-o-inbox')->modifyQueryUsing(fn ($query) => $query->where('folder', 'inbox')),
            'sent' => Tab::make('Sent')->icon('heroicon-o-paper-airplane')->modifyQueryUsing(fn ($query) => $query->where('folder', 'sent')),
            'drafts' => Tab::make('Drafts')->icon('heroicon-o-document')->modifyQueryUsing(fn ($query) => $query->where('folder', 'drafts')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateIcon('heroicon-o-envelope')
            ->emptyStateHeading('No email messages')
            ->emptyStateDescription('Messages sent to or received from this record will be displayed here.')
            ->columns([
                TextColumn::make('subject')->searchable()->limit(60),
                TextColumn::make('from_email')->label('From'),
                TextColumn::make('sent_at')->dateTime()->sortable()->placeholder('Draft'),
                TextColumn::make('folder')->badge(),
            ])
            ->defaultSort('sent_at', 'desc');
    }
}
