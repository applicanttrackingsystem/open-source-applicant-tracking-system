<?php

namespace App\Filament\Resources\Administration\AuditLogs;

use App\Filament\Resources\Administration\AuditLogs\Pages\ManageAuditLogs;
use App\Filament\Support\AdministrationOnly;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/audit-logs';

    protected static ?string $modelLabel = 'Log';

    protected static ?string $pluralModelLabel = 'Security log';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('account_id', auth()->user()->account_id)->with('actor');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('actor.display_name')->label('User')->icon('heroicon-m-user-circle')->placeholder('—'),
                TextColumn::make('event')->weight('bold')->searchable(),
                TextColumn::make('about')->label('Details')->wrap()->placeholder('—')
                    ->state(fn (AuditLog $record): string => collect($record->payload ?? [])->map(fn ($value) => is_array($value) ? implode(', ', $value) : $value)->implode(' · ')),
                TextColumn::make('ip')->label('IP address')->placeholder('—'),
                TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
        ];
    }
}
