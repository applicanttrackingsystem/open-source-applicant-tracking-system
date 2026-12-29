<?php

namespace App\Filament\Resources\Candidates;

use App\Filament\Resources\Candidates\Pages\CreateCandidate;
use App\Filament\Resources\Candidates\Pages\EditCandidate;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\AddressesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\CandidateMatchesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\DependentsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\EducationsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\EmergencyContactsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ExperiencesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\InterviewsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ResumeRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\SkillsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\SmsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\SocialProfilesRelationManager;
use App\Filament\Resources\Candidates\Schemas\CandidateForm;
use App\Filament\Resources\Candidates\Schemas\CandidateInfolist;
use App\Filament\Resources\Candidates\Tables\CandidatesTable;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\EmailsRelationManager;
use App\Filament\Resources\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Candidate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CandidateResource extends Resource
{
    protected static ?string $model = Candidate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        return CandidateForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CandidateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CandidatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ExperiencesRelationManager::class,
            EducationsRelationManager::class,
            SkillsRelationManager::class,
            ResumeRelationManager::class,
            SocialProfilesRelationManager::class,
            CandidateMatchesRelationManager::class,
            EmailsRelationManager::class,
            ActivitiesRelationManager::class,
            NotesRelationManager::class,
            AddressesRelationManager::class,
            DependentsRelationManager::class,
            EmergencyContactsRelationManager::class,
            InterviewsRelationManager::class,
            AttachmentsRelationManager::class,
            HistoryRelationManager::class,
            SmsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['owner', 'skills', 'industry']);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Position' => $record->current_position ?? '—',
            'Company' => $record->current_company ?? '—',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCandidates::route('/'),
            'create' => CreateCandidate::route('/create'),
            'view' => ViewCandidate::route('/{record}'),
            'edit' => EditCandidate::route('/{record}/edit'),
        ];
    }
}
