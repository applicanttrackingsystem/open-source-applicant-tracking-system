<?php

namespace App\Filament\Resources\Jobs;

use App\Filament\Resources\Candidates\RelationManagers\InterviewsRelationManager;
use App\Filament\Resources\Jobs\Pages\BoardJobCandidates;
use App\Filament\Resources\Jobs\Pages\BoardJobs;
use App\Filament\Resources\Jobs\Pages\CreateJob;
use App\Filament\Resources\Jobs\Pages\EditJob;
use App\Filament\Resources\Jobs\Pages\ListJobs;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Filament\Resources\Jobs\RelationManagers\JobMatchesRelationManager;
use App\Filament\Resources\Jobs\RelationManagers\JobTeamRelationManager;
use App\Filament\Resources\Jobs\RelationManagers\RecommendationsRelationManager;
use App\Filament\Resources\Jobs\RelationManagers\ReportsRelationManager;
use App\Filament\Resources\Jobs\RelationManagers\SourcingRelationManager;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use App\Filament\Resources\Jobs\Schemas\JobInfolist;
use App\Filament\Resources\Jobs\Tables\JobsTable;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Job;
use App\Support\Terminology;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class JobResource extends Resource
{
    protected static ?string $model = Job::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'position_name';

    public static function form(Schema $schema): Schema
    {
        return JobForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JobInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationGroup::make('Candidates', [JobMatchesRelationManager::class]),
            RelationGroup::make('Team', [JobTeamRelationManager::class]),
            RelationGroup::make('Recommendations', [RecommendationsRelationManager::class]),
            RelationGroup::make('Activities', [ActivitiesRelationManager::class]),
            RelationGroup::make('Notes', [NotesRelationManager::class]),
            RelationGroup::make('Interviews', [InterviewsRelationManager::class]),
            RelationGroup::make('Attachments', [AttachmentsRelationManager::class]),
            RelationGroup::make('Sourcing', [SourcingRelationManager::class]),
            RelationGroup::make('Reports', [ReportsRelationManager::class]),
            RelationGroup::make('History', [HistoryRelationManager::class]),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobs::route('/'),
            'board' => BoardJobs::route('/board'),
            'create' => CreateJob::route('/create'),
            'candidateBoard' => BoardJobCandidates::route('/{record}/board'),
            'view' => ViewJob::route('/{record}'),
            'edit' => EditJob::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            Terminology::organization() => $record->organization?->name ?? '—',
            'Status' => $record->status?->label() ?? '—',
        ];
    }
}
