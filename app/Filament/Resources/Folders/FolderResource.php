<?php

namespace App\Filament\Resources\Folders;

use App\Filament\Resources\Folders\Pages\ListFolders;
use App\Filament\Resources\Folders\Pages\ViewFolder;
use App\Filament\Resources\Folders\RelationManagers\CandidatesRelationManager;
use App\Filament\Resources\Folders\RelationManagers\TeamRelationManager;
use App\Filament\Resources\Folders\Schemas\FolderForm;
use App\Filament\Resources\Folders\Tables\FoldersTable;
use App\Models\Folder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FolderResource extends Resource
{
    protected static ?string $model = Folder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?string $navigationLabel = 'Folders';

    protected static ?string $modelLabel = 'folder';

    protected static ?string $pluralModelLabel = 'folders';

    protected static ?string $navigationParentItem = 'Candidates';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'folders';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function getRelations(): array
    {
        return [CandidatesRelationManager::class, TeamRelationManager::class];
    }

    public static function form(Schema $schema): Schema
    {
        return FolderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FoldersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFolders::route('/'),
            'view' => ViewFolder::route('/{record}'),
        ];
    }
}
