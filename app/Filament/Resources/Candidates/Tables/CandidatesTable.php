<?php

namespace App\Filament\Resources\Candidates\Tables;

use App\Filament\Pages\DuplicateCandidates;
use App\Filament\Resources\Candidates\Actions\CreateCandidateActions;
use App\Filament\Resources\Candidates\Actions\MassEmail;
use App\Filament\Resources\Candidates\Actions\ReachCandidate;
use App\Filament\Resources\Candidates\Schemas\CandidateInfolist;
use App\Filament\Support\Avatar;
use App\Filament\Support\ListLayout;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\Job;
use App\Models\User;
use App\Services\MatchService;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\NumberConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class CandidatesTable
{
    public static function configure(Table $table): Table
    {
        $agency = Terminology::isAgency();

        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->with(['owner', 'skills'])->withCount('matches'))
            ->columns([
                ImageColumn::make('photo_path')->label('')->circular()->disk(Attachment::DISK)->visibility('private')->defaultImageUrl(fn (Candidate $record) => Avatar::url($record->full_name)),
                TextColumn::make('full_name')
                    ->label('Candidate name')
                    ->searchable(['full_name', 'email', 'phone'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Candidate $record) => $record->current_position),
                TextColumn::make('reference')->label('Candidate reference')->copyable()->sortable()->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('location')->label('Candidate location')->toggleable(isToggledHiddenByDefault: ! $agency)->limit(24),
                TextColumn::make('current_position')->label('Current position')->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('current_company')->label('Current company')->toggleable(isToggledHiddenByDefault: ! $agency)->limit(24),
                TextColumn::make('notice_period')->label('Notice period')->suffix(' days')->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('current_salary')->label('Current salary')->money(fn ($record) => $record->current_salary_currency ?: 'USD')->placeholder('—')->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('expected_salary')->label('Expected salary')->money(fn ($record) => $record->expected_salary_currency ?: 'USD')->placeholder('—')->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('owner.display_name')->label('Candidate owner')->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('created_at')->label('Candidate created')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: ! $agency),
                TextColumn::make('first_name')->label('Candidate first name')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_name')->label('Candidate last name')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gender')->label('Gender')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('diploma')->label('Diploma')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('university')->label('University')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('birthdate')->label('Birth date')->date()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('address')->label('Candidate address')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')->label('Candidate email')->toggleable(isToggledHiddenByDefault: true)->copyable(),
                TextColumn::make('phone')->label('Candidate phone number')->toggleable(isToggledHiddenByDefault: true)->copyable(),
                TextColumn::make('skype')->label('Skype')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('other_contact')->label('Other contact')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('current_department')->label('Current department')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('industry.name')->label('Candidate industry')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('years_of_experience')->label('Years of experience')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('graduation_date')->label('Graduation')->date()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('current_benefits')->label('Current benefit')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('expected_benefits')->label('Expected benefit')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nationalities')->label('Nationalities')->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('languages')->label('Language')->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reference_name')->label('Candidate reference name')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gdpr_consent')->label('GDPR consent')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gdpr_consent_date')->label('GDPR consent date')->date()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('description')->label('Candidate description')->limit(40)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')->label('Source')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('detailed_source')->label('Detail source')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('medium')->label('Source medium')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('referrer_name')->label('Referrer name')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vendor_name')->label('Vendor name')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_internal')->label('Internal candidate')->boolean()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('duplicate_status')->label('Duplicate status')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Candidate updated date')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('matches_count')->label('Jobs')->badge()->color('info')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('skills.name')->label('Skills')->badge()->separator(',')->limitList(3)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('owner_id')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])),
                SelectFilter::make('source')->options(Options::sources()),
                SelectFilter::make('location')->options(fn () => Candidate::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location', 'location')),
                SelectFilter::make('industry_id')->label('Candidate industry')->relationship('industry', 'name'),
                SelectFilter::make('current_department')->label('Department')->options(fn () => Candidate::query()->whereNotNull('current_department')->distinct()->orderBy('current_department')->pluck('current_department', 'current_department')),
                SelectFilter::make('current_work_type')->label('Current work type')->options(Options::workTypes()),
                SelectFilter::make('expected_work_type')->label('Expected work type')->options(Options::workTypes()),
                SelectFilter::make('is_internal')->label('Internal candidate')->options([1 => 'Yes', 0 => 'No']),
                SelectFilter::make('duplicate_status')->label('Duplicate status')->options(fn () => Candidate::query()->whereNotNull('duplicate_status')->distinct()->pluck('duplicate_status', 'duplicate_status')),
                SelectFilter::make('university')->label('University')->options(fn () => Candidate::query()->whereNotNull('university')->distinct()->orderBy('university')->pluck('university', 'university')),
                SelectFilter::make('gdpr_consent')->label('GDPR consent')->options(Options::gdprConsents()),
                SelectFilter::make('gender')->label('Gender')->options(Options::genderOptions()),
                QueryBuilder::make('conditions')->label('Conditions')->constraints([
                    TextConstraint::make('full_name')->label('Candidate name'),
                    TextConstraint::make('current_position')->label('Current position'),
                    TextConstraint::make('current_company')->label('Current company'),
                    TextConstraint::make('location'),
                    NumberConstraint::make('years_of_experience')->label('Years of experience'),
                    NumberConstraint::make('notice_period')->label('Notice period (days)'),
                    NumberConstraint::make('expected_salary')->label('Expected salary'),
                    DateConstraint::make('created_at')->label('Created date'),
                ]),
                Filter::make('candidate_fields')->label('Candidate details')->form([
                    TextInput::make('candidate_name')->label('Candidate name'),
                    TextInput::make('candidate_email')->label('Candidate email'),
                    TextInput::make('candidate_phone')->label('Candidate phone'),
                    TextInput::make('candidate_reference')->label('Candidate reference'),
                    TextInput::make('medium')->label('Source medium'),
                    TextInput::make('referrer_name')->label('Referrer name'),
                ])->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->columnSpanFull()
                    ->query(fn ($query, array $data) => $query
                        ->when($data['candidate_name'] ?? null, fn ($q, $value) => $q->where('full_name', 'like', '%'.$value.'%'))
                        ->when($data['candidate_email'] ?? null, fn ($q, $value) => $q->where('email', 'like', '%'.$value.'%'))
                        ->when($data['candidate_phone'] ?? null, fn ($q, $value) => $q->where('phone', 'like', '%'.$value.'%'))
                        ->when($data['candidate_reference'] ?? null, fn ($q, $value) => $q->where('reference', 'like', '%'.$value.'%'))
                        ->when($data['medium'] ?? null, fn ($q, $value) => $q->where('medium', 'like', '%'.$value.'%'))
                        ->when($data['referrer_name'] ?? null, fn ($q, $value) => $q->where('referrer_name', 'like', '%'.$value.'%'))),
                SelectFilter::make('skills')->label('Skills')->relationship('skills', 'name')->multiple()->preload(),
                SelectFilter::make('years_of_experience')->label('Years of experience')->options(Options::yearsOfExperience()),
                SelectFilter::make('job_id')
                    ->label('Job')
                    ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))
                    ->query(fn ($query, array $state) => filled($state['value'] ?? null)
                        ? $query->whereHas('matches', fn ($q) => $q->where('job_id', $state['value']))
                        : $query),
                Filter::make('created_at')
                    ->label('Created date')
                    ->form([DatePicker::make('from')->label('From'), DatePicker::make('until')->label('Until')])
                    ->columns(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->filtersFormColumns(1)
            ->filtersFormSchema(fn (array $filters): array => [
                Section::make('Add condition')
                    ->schema([$filters['conditions']])
                    ->columnSpanFull()
                    ->collapsed(),
                Section::make('Candidate search')
                    ->description('Search by name, contact details, reference, or referral source.')
                    ->schema([$filters['candidate_fields']])
                    ->columnSpanFull(),
                Section::make('Quick filters')
                    ->schema([
                        $filters['owner_id'],
                        $filters['source'],
                        $filters['location'],
                        $filters['job_id'],
                        $filters['skills'],
                        $filters['years_of_experience'],
                    ])
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->columnSpanFull(),
                Section::make('More filters')
                    ->description('Additional candidate details, work preferences, and dates.')
                    ->schema([
                        $filters['industry_id'],
                        $filters['current_department'],
                        $filters['current_work_type'],
                        $filters['expected_work_type'],
                        $filters['is_internal'],
                        $filters['duplicate_status'],
                        $filters['university'],
                        $filters['gdpr_consent'],
                        $filters['gender'],
                        $filters['created_at'],
                    ])
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                    ->columnSpanFull()
                    ->collapsed(),
            ])
            ->filtersFormWidth(Width::SixExtraLarge)
            ->filtersFormMaxHeight('70vh')
            ->columnManagerColumns([
                'default' => 1,
                'md' => 2,
                'xl' => 4,
            ])
            ->columnManagerWidth(Width::SixExtraLarge)
            ->columnManagerMaxHeight('70vh')
            ->headerActions([
                CreateCandidateActions::dialog(),
                ActionGroup::make([
                    Action::make('duplicates')->label('Find duplicates')->icon('heroicon-o-document-duplicate')->url(fn (): string => DuplicateCandidates::getUrl())->visible(fn (): bool => DuplicateCandidates::canAccess()),
                ])->label('')->icon('heroicon-o-ellipsis-vertical'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('view')
                    ->label('View Candidate')
                    ->icon('heroicon-o-eye')
                    ->slideOver()
                    ->modalHeading('View Candidate')
                    ->modalIcon(Heroicon::OutlinedUser)
                    ->modalIconColor('info')
                    ->modalWidth(Width::SevenExtraLarge)
                    ->modalCloseButton()
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->extraModalWindowAttributes(['class' => 'candidate-profile-slide-over'])
                    ->schema(fn (Candidate $record): array => CandidateInfolist::slideOverComponents($record)),
                EditAction::make(),
                Action::make('addToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                    ->label('Add to Job')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Select::make('job_id')
                            ->label('Job')
                            ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(fn (Candidate $record, array $data) => app(MatchService::class)->addToJob($record->id, Job::query()->findOrFail($data['job_id']))),
                ReachCandidate::sms(),
                Action::make('delete')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.delete'))
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('An administrator can bring it back from Administration > Archived data.')
                    ->action(fn (Candidate $record) => $record->delete()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('addToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                        ->label('Add to Job')
                        ->icon('heroicon-o-plus-circle')
                        ->form([Select::make('job_id')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))->required()->searchable()])
                        ->action(function ($records, array $data) {
                            $job = Job::query()->findOrFail($data['job_id']);
                            foreach ($records as $record) {
                                try {
                                    app(MatchService::class)->addToJob($record->id, $job);
                                } catch (ValidationException) {
                                    // already added: skip duplicates
                                }
                            }
                        }),
                    BulkAction::make('addToFolder')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('folders.edit'))
                        ->label('Add to Folder')
                        ->icon('heroicon-o-folder-plus')
                        ->form([Select::make('folder_id')->options(fn () => Folder::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id'))->required()])
                        ->action(fn ($records, array $data) => Folder::query()->visibleTo(auth()->user())->findOrFail($data['folder_id'])->candidates()->syncWithoutDetaching($records->pluck('id')->all())),
                    BulkAction::make('owner')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.edit'))
                        ->label('Edit owner')
                        ->form([Select::make('owner_id')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))->required()])
                        ->action(fn ($records, array $data) => $records->each(fn (Candidate $c) => $c->forceFill(['owner_id' => $data['owner_id']])->save())),
                    MassEmail::make(),
                    ReachCandidate::bulkSms(),
                    DeleteBulkAction::make()->label('Archive')->icon('heroicon-o-archive-box'),
                ]),
            ]), 'candidates');
    }
}
