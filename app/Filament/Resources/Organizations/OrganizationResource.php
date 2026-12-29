<?php

namespace App\Filament\Resources\Organizations;

use App\Filament\Resources\Organizations\Pages\BoardOrganizations;
use App\Filament\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Resources\Organizations\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\Organizations\RelationManagers\GuestsRelationManager;
use App\Filament\Resources\Organizations\RelationManagers\JobsRelationManager;
use App\Filament\Resources\Organizations\RelationManagers\TeamRelationManager;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use App\Filament\Resources\Organizations\Schemas\OrganizationInfolist;
use App\Filament\Resources\Organizations\Tables\OrganizationsTable;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Organization;
use App\Support\Terminology;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'clients';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return Terminology::organizations();
    }

    public static function getModelLabel(): string
    {
        return Terminology::organization();
    }

    public static function getPluralModelLabel(): string
    {
        return Terminology::organizations();
    }

    public static function form(Schema $schema): Schema
    {
        return OrganizationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrganizationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrganizationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            JobsRelationManager::class,
            ContactsRelationManager::class,
            ActivitiesRelationManager::class,
            NotesRelationManager::class,
            AttachmentsRelationManager::class,
            TeamRelationManager::class,
            GuestsRelationManager::class,
            HistoryRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['industry', 'owner', 'stage']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizations::route('/'),
            'create' => CreateOrganization::route('/create'),
            'board' => BoardOrganizations::route('/board'),
            'view' => ViewOrganization::route('/{record}'),
            'edit' => EditOrganization::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Industry' => $record->industry?->name ?? '—'];
    }
}
