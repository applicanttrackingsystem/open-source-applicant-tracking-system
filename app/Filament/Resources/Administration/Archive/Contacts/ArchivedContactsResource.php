<?php

namespace App\Filament\Resources\Administration\Archive\Contacts;

use App\Filament\Resources\Administration\Archive\Contacts\Pages\ManageArchivedContacts;
use App\Filament\Support\AdministrationOnly;
use App\Models\Contact;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ArchivedContactsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/archive/contacts';

    protected static ?string $modelLabel = 'Archived contact';

    protected static ?string $pluralModelLabel = 'Archived contacts';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class])->onlyTrashed();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label('Name')->weight('bold')->searchable(),
                TextColumn::make('deleted_at')->label('Archived on')->dateTime()->sortable(),
            ])
            ->defaultSort('deleted_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    RestoreAction::make(),
                    ForceDeleteAction::make()->modalDescription('This permanently removes the record and cannot be undone.'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([RestoreBulkAction::make(), ForceDeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageArchivedContacts::route('/')];
    }
}
