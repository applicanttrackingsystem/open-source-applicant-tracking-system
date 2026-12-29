<?php

namespace App\Filament\Resources\Referrals;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Referrals\Pages\ManageReferrals;
use App\Models\Referral;
use App\Support\FeatureFlags;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReferralResource extends Resource
{
    protected static ?string $model = Referral::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 21;

    protected static ?string $slug = 'referrals';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return FeatureFlags::enabled('referrals') && $user?->hasPermission('candidates.view') && $user->hasPermission('matches.view');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        // whereHas also drops jobs of clients this person may not see.
        return parent::getEloquentQuery()->whereHas('job')->with(['job', 'candidate']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('candidate.full_name')->label('Candidate')->weight('bold')->color('primary')->searchable()->placeholder('Archived')
                    ->url(fn (Referral $record): ?string => $record->candidate ? CandidateResource::getUrl('view', ['record' => $record->candidate]) : null),
                TextColumn::make('job.position_name')->label('Job')->color('primary')->searchable()
                    ->url(fn (Referral $record): ?string => $record->job ? JobResource::getUrl('view', ['record' => $record->job]) : null),
                TextColumn::make('stage')->badge()->placeholder('—')
                    ->state(fn (Referral $record): ?string => ($match = $record->match()) ? ($match->is_dropped ? 'Dropped' : $match->stage?->name) : null),
                TextColumn::make('referrer_name')->label('Referred by')->description(fn (Referral $record): string => $record->referrer_email)->searchable(['referrer_name', 'referrer_email']),
                TextColumn::make('message')->limit(60)->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->label('Referred on')->date()->sortable(),
            ])
            ->filters([SelectFilter::make('job_id')->label('Job')->relationship('job', 'position_name')->searchable()->preload()])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No referrals yet')
            ->emptyStateDescription('Each job on your career page has a "Refer someone" link. People sent in that way appear here.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageReferrals::route('/')];
    }
}
