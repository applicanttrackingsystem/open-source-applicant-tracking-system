<?php

namespace App\Filament\Resources\Administration\Archive\Jobs;

use App\Filament\Resources\Administration\Archive\Jobs\Pages\ManageArchivedJobs;
use App\Filament\Support\AdministrationOnly;
use App\Models\Job;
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

class ArchivedJobsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = Job::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/archive/jobs';

    protected static ?string $modelLabel = 'Archived job';

    protected static ?string $pluralModelLabel = 'Archived jobs';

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
                TextColumn::make('position_name')->label('Name')->weight('bold')->searchable(),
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
        return ['index' => ManageArchivedJobs::route('/')];
    }
}
