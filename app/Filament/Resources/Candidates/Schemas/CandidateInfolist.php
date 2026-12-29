<?php

namespace App\Filament\Resources\Candidates\Schemas;

use App\Enums\EmploymentStatus;
use App\Filament\Pages\Copilot;
use App\Filament\Resources\Candidates\Actions\HeaderActions;
use App\Filament\Resources\Candidates\Actions\ReachCandidate;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\CandidateMatchesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\InterviewsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ResumeRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\SocialProfilesRelationManager;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\EmailsRelationManager;
use App\Filament\Resources\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\HistoryLog;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Skill;
use App\Models\Tag;
use App\Services\MatchService;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CandidateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::summaryComponents(),
        ]);
    }

    /**
     * @return array<Component>
     */
    public static function slideOverComponents(Candidate $candidate): array
    {
        return [
            self::profileHeader(),
            Tabs::make('Candidate profile')
                ->tabs([
                    Tab::make('Summary')
                        ->icon('heroicon-o-user')
                        ->schema(self::summaryComponents()),
                    self::relationTab('Resume', 'heroicon-o-document-text', ResumeRelationManager::class, $candidate),
                    self::relationTab('Inbox', 'heroicon-o-envelope', EmailsRelationManager::class, $candidate),
                    self::relationTab('Social', 'heroicon-o-share', SocialProfilesRelationManager::class, $candidate),
                    self::relationTab('Jobs', 'heroicon-o-briefcase', CandidateMatchesRelationManager::class, $candidate)
                        ->badge($candidate->matches()->count())
                        ->badgeColor('info'),
                    Tab::make('Recommendation')
                        ->icon('heroicon-o-sparkles')
                        ->schema([
                            Section::make('Recommendations')
                                ->description('Candidate match scores and recommendations for assigned jobs.')
                                ->schema([
                                    RepeatableEntry::make('recommended_matches')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record) => $record->matches()
                                            ->with(['job', 'stage'])
                                            ->whereNotNull('ai_score')
                                            ->latest()
                                            ->limit(5)
                                            ->get())
                                        ->schema([
                                            TextEntry::make('job.position_name')->label('Job')->weight('bold'),
                                            TextEntry::make('stage.name')->label('Stage')->badge(),
                                            TextEntry::make('ai_score')->label('Match score')->suffix('%')->badge(),
                                        ])
                                        ->placeholder('No recommendations available yet.'),
                                ]),
                        ]),
                    self::relationTab('Activities', 'heroicon-o-clock', ActivitiesRelationManager::class, $candidate),
                    self::relationTab('Notes', 'heroicon-o-pencil-square', NotesRelationManager::class, $candidate),
                    self::relationTab('Interview', 'heroicon-o-chat-bubble-left-right', InterviewsRelationManager::class, $candidate),
                    self::relationTab('Attachments', 'heroicon-o-paper-clip', AttachmentsRelationManager::class, $candidate),
                    self::relationTab('History', 'heroicon-o-clock', HistoryRelationManager::class, $candidate),
                ]),
        ];
    }

    /**
     * @return array<Component>
     */
    private static function summaryComponents(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 2])
                ->schema([
                    Grid::make(1)
                        ->schema([
                            Section::make('Candidate Details')
                                ->columns(1)
                                ->inlineLabel()
                                ->schema([
                                    TextEntry::make('full_name')->label('Candidate name')->weight('bold'),
                                    TextEntry::make('reference')->label('Candidate reference')->badge()->copyable(),
                                    self::editableEntry(
                                        'first_name',
                                        'First name',
                                        TextInput::make('value')->maxLength(100),
                                    ),
                                    self::editableEntry(
                                        'last_name',
                                        'Last name',
                                        TextInput::make('value')->maxLength(100),
                                    ),
                                    self::editableEntry(
                                        'gender',
                                        'Gender',
                                        Select::make('value')->options(Options::genderOptions())->placeholder('None')->native(false),
                                    )->formatStateUsing(fn ($state): string => filled($state) ? ucfirst((string) $state) : 'None'),
                                    self::editableEntry(
                                        'diploma',
                                        'Diploma',
                                        TextInput::make('value')->maxLength(150),
                                    ),
                                    self::editableEntry(
                                        'university',
                                        'University',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'current_company',
                                        'Current company',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'current_position',
                                        'Current position',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'location',
                                        'Candidate location',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'birthdate',
                                        'Birthdate',
                                        DatePicker::make('value')->maxDate(now()->subDay()),
                                    )->date(),
                                    self::editableEntry(
                                        'address',
                                        'Candidate address',
                                        Textarea::make('value')->rows(2)->maxLength(500),
                                    )->columnSpanFull(),
                                    self::editableEntry(
                                        'email',
                                        'Email address',
                                        TextInput::make('value')->email()->maxLength(254),
                                        extraSuffixActions: [
                                            Action::make('sendEmail')
                                                ->label('Send email')
                                                ->icon('heroicon-o-envelope')
                                                ->url(fn (Candidate $record): string => 'mailto:'.$record->email)
                                                ->visible(fn (Candidate $record): bool => filled($record->email)),
                                        ],
                                    )->copyable(),
                                    self::editableEntry(
                                        'phone',
                                        'Phone number',
                                        TextInput::make('value')->tel()->maxLength(30)->rule('regex:/^[0-9+()\\-\\s.]{6,30}$/'),
                                        extraSuffixActions: [
                                            Action::make('callCandidate')
                                                ->label('Call')
                                                ->icon('heroicon-o-phone')
                                                ->url(fn (Candidate $record): string => 'tel:'.$record->phone)
                                                ->visible(fn (Candidate $record): bool => filled($record->phone)),
                                            Action::make('whatsAppCandidate')
                                                ->label('WhatsApp')
                                                ->icon('heroicon-o-chat-bubble-left-right')
                                                ->url(fn (Candidate $record): string => 'https://wa.me/'.preg_replace('/\D+/', '', (string) $record->phone))
                                                ->openUrlInNewTab()
                                                ->visible(fn (Candidate $record): bool => filled($record->phone)),
                                        ],
                                    ),
                                    self::editableEntry(
                                        'skype',
                                        'Skype',
                                        TextInput::make('value')->maxLength(100),
                                    ),
                                    self::editableEntry(
                                        'other_contact',
                                        'Other contact',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                ]),
                            Section::make('Employee Details')
                                ->columns(1)
                                ->inlineLabel()
                                ->visible(fn (Candidate $record): bool => self::latestMatch($record)?->hired_at !== null)
                                ->headerActions([self::editEmployeeDetailsAction()])
                                ->schema([
                                    TextEntry::make('employee_status')
                                        ->label('Employment status')
                                        ->state(fn (Candidate $record): string => self::latestMatch($record)?->employment_status?->label() ?? 'Not hired')
                                        ->badge()
                                        ->color(fn (Candidate $record): string => self::latestMatch($record)?->hired_at ? 'success' : 'gray'),
                                    TextEntry::make('employee_hired_at')
                                        ->label('Hired date')
                                        ->state(fn (Candidate $record) => self::latestMatch($record)?->hired_at)
                                        ->dateTime()
                                        ->placeholder('—'),
                                    self::editableMatchEntry('start_date', 'Start date', DatePicker::make('value'))->date(),
                                    self::editableMatchEntry('probation_end_date', 'Probation end date', DatePicker::make('value'))->date(),
                                    self::editableMatchEntry('left_date', 'Left date', DatePicker::make('value'))->date(),
                                    TextEntry::make('employee_job')
                                        ->label('Employee job')
                                        ->state(fn (Candidate $record): ?string => self::latestMatch($record)?->job?->position_name)
                                        ->placeholder('—'),
                                    TextEntry::make('employee_client')
                                        ->label(Terminology::organization())
                                        ->state(fn (Candidate $record): ?string => self::latestMatch($record)?->job?->organization?->name)
                                        ->placeholder('—'),
                                    TextEntry::make('current_department')->label('Department')->placeholder('—'),
                                ]),
                            Section::make('Activity Log')
                                ->columns(1)
                                ->inlineLabel()
                                ->schema([
                                    TextEntry::make('source')->label('Source')->badge(),
                                    TextEntry::make('created_at')->label('Created date')->dateTime(),
                                    TextEntry::make('resume_added_at')
                                        ->label('Date resume added')
                                        ->state(fn (Candidate $record): string => self::resumeAddedAt($record)),
                                    TextEntry::make('creator.displayName')->label('Created by')->badge()->placeholder('—'),
                                    TextEntry::make('last_updated')
                                        ->label('Last updated')
                                        ->state(fn (Candidate $record): string => $record->updated_at
                                            ? $record->updated_at->diffForHumans().' ('.$record->updated_at->format('Y-m-d H:i').')'
                                            : '—')
                                        ->columnSpanFull(),
                                ]),
                            Section::make('Latest History')
                                ->schema([
                                    RepeatableEntry::make('recentHistory')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record) => $record->history()->with('actor')->latest('created_at')->limit(5)->get())
                                        ->schema([
                                            TextEntry::make('actor.displayName')->hiddenLabel()->badge()->placeholder('System'),
                                            TextEntry::make('description')
                                                ->hiddenLabel()
                                                ->state(fn (HistoryLog $record): string => $record->description()),
                                            TextEntry::make('created_at')->hiddenLabel()->since()->color('gray'),
                                        ])
                                        ->contained(false)
                                        ->columns(3)
                                        ->placeholder('No recent history yet.'),
                                ]),
                            self::sectionWithAdd(
                                Section::make('Latest Notes'),
                                fn (string $suffix): Action => self::addNoteAction($suffix),
                                fn (Candidate $record): int => $record->notes()->count(),
                                'No notes added yet',
                                [
                                    RepeatableEntry::make('recentNotes')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record) => $record->notes()->with('author')->latest()->limit(3)->get())
                                        ->schema([
                                            TextEntry::make('body')
                                                ->hiddenLabel()
                                                ->formatStateUsing(fn ($state): string => strip_tags((string) $state)),
                                            TextEntry::make('author.displayName')->hiddenLabel()->badge()->placeholder('System'),
                                            TextEntry::make('created_at')->hiddenLabel()->since()->color('gray'),
                                        ])
                                        ->contained(false)
                                        ->columns(3),
                                ],
                            ),
                            self::sectionWithAdd(
                                Section::make('Addresses'),
                                fn (string $suffix): Action => self::addRelatedAction('addAddress'.$suffix, 'Add address', 'addresses', [
                                    Select::make('address_type')->label('Type')->options(Options::addressTypes())->native(false),
                                    TextInput::make('line1')->label('Street')->required()->maxLength(255),
                                    TextInput::make('line2')->label('Address line 2')->maxLength(255),
                                    TextInput::make('district')->label('City')->maxLength(100),
                                    TextInput::make('province')->label('State')->maxLength(100),
                                    TextInput::make('postcode')->label('Postal code')->maxLength(20),
                                    TextInput::make('country')->label('Country')->maxLength(100),
                                ]),
                                fn (Candidate $record): int => $record->addresses()->count(),
                                'No addresses added yet',
                                [
                                    TextEntry::make('address_list')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record): array => $record->addresses
                                            ->map(fn ($address): string => collect([$address->line1, $address->district, $address->province, $address->postcode, $address->country])->filter()->implode(', '))
                                            ->filter()
                                            ->values()
                                            ->all())
                                        ->listWithLineBreaks(),
                                ],
                            ),
                            self::sectionWithAdd(
                                Section::make('Dependents'),
                                fn (string $suffix): Action => self::addRelatedAction('addDependent'.$suffix, 'Add dependent', 'dependents', [
                                    TextInput::make('name')->required()->maxLength(255),
                                    TextInput::make('relationship')->label('Relationship')->required()->maxLength(100),
                                    DatePicker::make('birthdate')->label('Birthdate'),
                                ]),
                                fn (Candidate $record): int => $record->dependents()->count(),
                                'No dependents added yet',
                                [TextEntry::make('dependents.name')->hiddenLabel()->listWithLineBreaks()],
                            ),
                            self::sectionWithAdd(
                                Section::make('Emergency Contacts'),
                                fn (string $suffix): Action => self::addRelatedAction('addEmergencyContact'.$suffix, 'Add emergency contact', 'emergencyContacts', [
                                    TextInput::make('name')->required()->maxLength(255),
                                    TextInput::make('relationship')->maxLength(100),
                                    TextInput::make('mobile_number')->label('Phone')->tel()->maxLength(30),
                                    TextInput::make('email')->email()->maxLength(254),
                                ]),
                                fn (Candidate $record): int => $record->emergencyContacts()->count(),
                                'No emergency contacts added yet',
                                [TextEntry::make('emergencyContacts.name')->hiddenLabel()->listWithLineBreaks()],
                            ),
                        ]),
                    Grid::make(1)
                        ->schema([
                            self::sectionWithAdd(
                                Section::make('Skills'),
                                fn (string $suffix): Action => self::addSkillsAction($suffix),
                                fn (Candidate $record): int => $record->skills()->count(),
                                'No skills added yet',
                                [TextEntry::make('skills.name')->hiddenLabel()->badge()->separator(', ')],
                            ),
                            Section::make('Additional Information')
                                ->columns(1)
                                ->inlineLabel()
                                ->schema([
                                    self::editableEntry(
                                        'current_department',
                                        'Current department',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'industry_id',
                                        'Industry',
                                        Select::make('value')
                                            ->options(fn () => Industry::query()->orderBy('name')->pluck('name', 'id'))
                                            ->searchable()
                                            ->native(false)
                                            ->rules(fn (): array => [
                                                Rule::exists('industries', 'id')
                                                    ->where('account_id', auth()->user()->account_id),
                                            ]),
                                        'industry.name',
                                    ),
                                    self::editableEntry(
                                        'years_of_experience',
                                        'Years of experience',
                                        Select::make('value')->options(Options::yearsOfExperience())->native(false),
                                    )->formatStateUsing(fn ($state): string => filled($state) ? "{$state}+" : 'N/A'),
                                    self::editableEntry(
                                        'graduation_date',
                                        'Graduation date',
                                        DatePicker::make('value'),
                                    )->date(),
                                    self::editableEntry(
                                        'current_salary',
                                        'Current salary',
                                        TextInput::make('value')->numeric()->minValue(0),
                                    )->money(fn (Candidate $record): string => $record->current_salary_currency ?: 'USD'),
                                    self::editableEntry(
                                        'current_benefits',
                                        'Current benefits',
                                        Textarea::make('value')->rows(2),
                                    ),
                                    self::editableEntry(
                                        'notice_period',
                                        'Notice period',
                                        Select::make('value')->options(Options::noticePeriods())->native(false),
                                    )->suffix(' days'),
                                    self::editableEntry(
                                        'expected_salary',
                                        'Expected salary',
                                        TextInput::make('value')->numeric()->minValue(0),
                                    )->money(fn (Candidate $record): string => $record->expected_salary_currency ?: 'USD'),
                                    self::editableEntry(
                                        'expected_benefits',
                                        'Expected benefits',
                                        Textarea::make('value')->rows(2),
                                    ),
                                    self::editableEntry(
                                        'nationalities',
                                        'Nationalities',
                                        TagsInput::make('value')->placeholder('Add nationality')->rules(['array']),
                                    )->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state),
                                    self::editableEntry(
                                        'languages',
                                        'Languages',
                                        TagsInput::make('value')->placeholder('Add language')->rules(['array']),
                                    )->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state),
                                    self::editableEntry(
                                        'reference_name',
                                        'Candidate reference name',
                                        TextInput::make('value')->maxLength(255),
                                    ),
                                    self::editableEntry(
                                        'gdpr_consent',
                                        'GDPR consent',
                                        Select::make('value')->options(Options::gdprConsents())->native(false),
                                    )->badge(),
                                    self::editableEntry(
                                        'email_consent',
                                        'Email consent',
                                        Select::make('value')->options(Options::consents())->native(false),
                                    )->badge(),
                                    self::editableEntry(
                                        'description',
                                        'Candidate description',
                                        RichEditor::make('value')->columnSpanFull(),
                                    )->formatStateUsing(fn ($state): string => strip_tags((string) $state))->columnSpanFull(),
                                ]),
                            self::sectionWithAdd(
                                Section::make('Experience'),
                                fn (string $suffix): Action => self::addRelatedAction('addExperience'.$suffix, 'Add experience', 'experiences', [
                                    TextInput::make('job_title')->label('Job title')->required()->maxLength(255),
                                    TextInput::make('employer')->label('Company')->required()->maxLength(255),
                                    TextInput::make('location')->maxLength(255),
                                    DatePicker::make('start_date'),
                                    Toggle::make('is_current')->label('Current role')->live(),
                                    DatePicker::make('end_date')->disabled(fn (Get $get): bool => (bool) $get('is_current')),
                                    Textarea::make('description')->rows(3)->columnSpanFull(),
                                ]),
                                fn (Candidate $record): int => $record->experiences()->count(),
                                'No experiences added yet',
                                [
                                    TextEntry::make('experience_list')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record): array => $record->experiences
                                            ->map(fn ($experience): string => collect([$experience->job_title, $experience->employer])->filter()->implode(' — '))
                                            ->filter()
                                            ->values()
                                            ->all())
                                        ->listWithLineBreaks(),
                                ],
                            ),
                            self::sectionWithAdd(
                                Section::make('Education'),
                                fn (string $suffix): Action => self::addRelatedAction('addEducation'.$suffix, 'Add education', 'educations', [
                                    TextInput::make('school')->label('School / University')->required()->maxLength(255),
                                    Select::make('degree')->options(Options::degrees())->required()->native(false),
                                    TextInput::make('specialization')->label('Field of study')->maxLength(255),
                                    DatePicker::make('start_date'),
                                    DatePicker::make('end_date'),
                                    TextInput::make('final_grade')->label('Grade / GPA')->maxLength(50),
                                    Textarea::make('description')->rows(3)->columnSpanFull(),
                                ]),
                                fn (Candidate $record): int => $record->educations()->count(),
                                'No educations added yet',
                                [
                                    TextEntry::make('education_list')
                                        ->hiddenLabel()
                                        ->state(fn (Candidate $record): array => $record->educations
                                            ->map(fn ($education): string => collect([$education->school, Options::degrees()[$education->degree] ?? $education->degree, $education->specialization])->filter()->implode(' — '))
                                            ->filter()
                                            ->values()
                                            ->all())
                                        ->listWithLineBreaks(),
                                ],
                            ),
                            Section::make('Jobs')
                                ->headerActions([self::addJobAction()->label('Add')->link()->icon('heroicon-m-plus')])
                                ->schema([
                                    RepeatableEntry::make('matches')
                                        ->hiddenLabel()
                                        ->contained(false)
                                        ->schema([
                                            TextEntry::make('job.position_name')->hiddenLabel()->weight('bold')->color('primary')->columnSpanFull(),
                                            TextEntry::make('job.organization.name')->hiddenLabel()->color('gray')->icon('heroicon-m-building-office')->placeholder('—'),
                                            TextEntry::make('stage.name')->hiddenLabel()->badge(),
                                            TextEntry::make('owner.displayName')->hiddenLabel()->badge()->color('gray')->placeholder('—'),
                                        ])
                                        ->columns(3)
                                        ->placeholder('No jobs assigned yet.'),
                                ]),
                            self::sectionWithAdd(
                                Section::make('Folders'),
                                fn (string $suffix): Action => self::addFolderAction($suffix),
                                fn (Candidate $record): int => $record->folders()->count(),
                                'This candidate is not added to any folders yet',
                                [TextEntry::make('folders.name')->hiddenLabel()->badge()->separator(', ')],
                            ),
                        ]),
                ])
                ->columnSpanFull(),
        ];
    }

    public static function profileHeader(): Section
    {
        return Section::make()
            ->schema([
                Flex::make([
                    Grid::make(1)
                        ->schema([
                            ImageEntry::make('photo_path')
                                ->hiddenLabel()
                                ->disk(Attachment::DISK)
                                ->visibility('private')
                                ->imageSize(72)
                                ->circular()
                                ->visible(fn (Candidate $record): bool => filled($record->photo_path)),
                            TextEntry::make('initials')
                                ->hiddenLabel()
                                ->state(fn (Candidate $record): string => $record->initials())
                                ->badge()
                                ->color('primary')
                                ->size(TextSize::Large)
                                ->visible(fn (Candidate $record): bool => blank($record->photo_path)),
                            Actions::make([
                                self::editPhotoAction()
                                    ->label('Change photo')
                                    ->link()
                                    ->size('xs'),
                            ])->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false),
                        ])
                        ->grow(false),
                    Grid::make(1)
                        ->gap(false)
                        ->schema([
                            TextEntry::make('full_name')
                                ->hiddenLabel()
                                ->weight('bold')
                                ->size(TextSize::Large),
                            TextEntry::make('headline')
                                ->hiddenLabel()
                                ->color('gray')
                                ->state(fn (Candidate $record): string => collect([
                                    filled($record->current_position) ? $record->current_position.(filled($record->current_company) ? ' at '.$record->current_company : '') : null,
                                    $record->location,
                                ])->filter()->implode(' · '))
                                ->placeholder('No position or location added yet'),
                            Flex::make([
                                TextEntry::make('tags.name')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->placeholder('No tags')
                                    ->grow(false),
                                Actions::make([
                                    self::manageTagsAction()
                                        ->link()
                                        ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false),
                                ])->key('tag_actions')->grow(false),
                            ])
                                ->verticalAlignment(VerticalAlignment::Center),
                        ]),
                    Actions::make([
                        Action::make('askAI')
                            ->label('Ask AI')
                            ->icon('heroicon-o-sparkles')
                            ->color('primary')
                            ->url(fn (Candidate $record): string => Copilot::getUrl(['candidate' => $record->id])),
                        ActionGroup::make([
                            Action::make('editCandidate')
                                ->label('Edit')
                                ->icon('heroicon-o-pencil-square')
                                ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
                                ->url(fn (Candidate $record): string => CandidateResource::getUrl('edit', ['record' => $record])),
                            ReachCandidate::sms(),
                            ReachCandidate::findEmail('candidates.edit'),
                            HeaderActions::merge(),
                            HeaderActions::export(),
                            HeaderActions::archive(),
                        ])
                            ->label('More Options')
                            ->icon('heroicon-o-ellipsis-vertical'),
                    ])->key('header_actions')->grow(false),
                ])->from('md'),
            ]);
    }

    private static function editableEntry(
        string $attribute,
        string $label,
        Field $field,
        ?string $statePath = null,
        array $extraSuffixActions = [],
    ): TextEntry {
        return TextEntry::make($statePath ?? $attribute)
            ->label($label)
            ->placeholder(fn (Candidate $record): string => auth()->user()?->can('update', $record) ? "\u{00A0}" : '—')
            ->afterContent([
                ...$extraSuffixActions,
                Action::make("edit_{$attribute}")
                    ->overlayParentActions()
                    ->modalHeading(fn (Candidate $record): string => (filled($record->getAttribute($attribute)) ? 'Edit ' : 'Add ').mb_strtolower($label))
                    ->label(fn (Candidate $record): string => filled($record->getAttribute($attribute)) ? 'Edit' : 'Add')
                    ->icon(fn (Candidate $record): string => filled($record->getAttribute($attribute)) ? 'heroicon-o-pencil-square' : 'heroicon-o-plus')
                    ->link()
                    ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->form([$field])
                    ->fillForm(fn (Candidate $record): array => [
                        'value' => $record->getAttribute($attribute),
                    ])
                    ->action(function (array $data, Candidate $record) use ($attribute): void {
                        Gate::authorize('update', $record);

                        $record->forceFill([
                            $attribute => $data['value'] ?? null,
                            'updated_by' => auth()->id(),
                        ])->save();
                    }),
            ]);
    }

    private static function editableMatchEntry(string $attribute, string $label, Field $field): TextEntry
    {
        return TextEntry::make("employee_{$attribute}")
            ->label($label)
            ->state(fn (Candidate $record) => self::latestMatch($record)?->getAttribute($attribute))
            ->placeholder(fn (Candidate $record): string => self::latestMatch($record) ? "\u{00A0}" : 'Add to a job first')
            ->afterContent(
                Action::make("edit_employee_{$attribute}")
                    ->overlayParentActions()
                    ->modalHeading(fn (Candidate $record): string => (filled(self::latestMatch($record)?->getAttribute($attribute)) ? 'Edit ' : 'Add ').mb_strtolower($label))
                    ->label(fn (Candidate $record): string => filled(self::latestMatch($record)?->getAttribute($attribute)) ? 'Edit' : 'Add')
                    ->icon(fn (Candidate $record): string => filled(self::latestMatch($record)?->getAttribute($attribute)) ? 'heroicon-o-pencil-square' : 'heroicon-o-plus')
                    ->link()
                    ->visible(fn (Candidate $record): bool => self::latestMatch($record) !== null && (auth()->user()?->can('update', $record) ?? false))
                    ->form([$field])
                    ->fillForm(fn (Candidate $record): array => [
                        'value' => self::latestMatch($record)?->getAttribute($attribute),
                    ])
                    ->action(function (array $data, Candidate $record) use ($attribute): void {
                        Gate::authorize('update', $record);

                        $match = self::latestMatch($record);

                        if (! $match) {
                            throw ValidationException::withMessages([
                                'value' => 'Add the candidate to a job before editing employee details.',
                            ]);
                        }

                        $match->forceFill([$attribute => $data['value'] ?? null])->save();
                    }),
            );
    }

    /**
     * Section with a header "+" when it has rows, or a centered Add button when empty.
     *
     * @param  \Closure(string): Action  $makeAction
     * @param  array<Component>  $body
     */
    private static function sectionWithAdd(Section $section, \Closure $makeAction, \Closure $count, string $emptyText, array $body): Section
    {
        $icon = match ($section->getHeading()) {
            'Addresses' => 'heroicon-o-map-pin',
            'Dependents' => 'heroicon-o-users',
            'Emergency Contacts' => 'heroicon-o-phone',
            'Skills' => 'heroicon-o-bolt',
            'Folders' => 'heroicon-o-folder',
            'Experience' => 'heroicon-o-briefcase',
            'Education' => 'heroicon-o-academic-cap',
            'Latest Notes' => 'heroicon-o-pencil-square',
            default => 'heroicon-o-plus-circle',
        };

        return $section
            ->headerActions([
                $makeAction('Header')
                    ->label('Add')
                    ->link()
                    ->icon('heroicon-m-plus')
                    ->visible(fn (Candidate $record): bool => $count($record) > 0 && (auth()->user()?->can('update', $record) ?? false)),
            ])
            ->schema([
                ...array_map(fn (Component $component): Component => $component->visible(fn (Candidate $record): bool => $count($record) > 0), $body),
                EmptyState::make($emptyText)
                    ->icon($icon)
                    ->contained(false)
                    ->footer(fn (): array => [
                        Actions::make([
                            $makeAction('Empty')->label('Add')->outlined()->icon('heroicon-m-plus')->size('sm'),
                        ])->alignment(Alignment::Center),
                    ])
                    ->visible(fn (Candidate $record): bool => $count($record) === 0),
            ]);
    }

    private static function addFolderAction(string $suffix = ''): Action
    {
        return Action::make('addFolder'.$suffix)
            ->overlayParentActions()
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->modalHeading('Add to folder')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->form([
                Select::make('folder_id')
                    ->label('Folder')
                    ->options(fn () => Folder::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);
                Folder::query()->findOrFail($data['folder_id'])->candidates()->syncWithoutDetaching([$record->getKey()]);
            });
    }

    private static function addRelatedAction(string $name, string $label, string $relationship, array $form): Action
    {
        return Action::make($name)
            ->overlayParentActions()
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->form($form)
            ->modalHeading($label)
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->action(function (array $data, Candidate $record) use ($relationship): void {
                Gate::authorize('update', $record);
                $record->{$relationship}()->create($data);
            });
    }

    private static function addNoteAction(string $suffix = ''): Action
    {
        return Action::make('addNote'.$suffix)
            ->overlayParentActions()
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->form([
                RichEditor::make('body')->label('Note')->required()->columnSpanFull(),
                Select::make('visibility')->options(Options::visibilityOptions())->default('private')->required()->native(false),
            ])
            ->modalHeading('Add note')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);

                $record->notes()->create([
                    ...$data,
                    'account_id' => auth()->user()->account_id,
                    'created_by' => auth()->id(),
                ]);
            });
    }

    private static function addSkillsAction(string $suffix = ''): Action
    {
        return Action::make('addSkills'.$suffix)
            ->overlayParentActions()
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->form([
                Select::make('skills')
                    ->label('Skills')
                    ->multiple()
                    ->searchable()
                    ->options(fn () => Skill::query()->orderBy('name')->pluck('name', 'id'))
                    ->rules(fn (): array => [
                        'array',
                        Rule::exists('skills', 'id')->where('account_id', auth()->user()->account_id),
                    ])
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(100),
                    ])
                    ->createOptionUsing(fn (array $data): int => Skill::query()->firstOrCreate([
                        'account_id' => auth()->user()->account_id,
                        'name' => $data['name'],
                    ])->getKey()),
            ])
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);

                $record->skills()->syncWithoutDetaching($data['skills'] ?? []);
                $record->forceFill(['updated_by' => auth()->id()])->save();
            });
    }

    private static function addJobAction(): Action
    {
        return Action::make('addJob')
            ->overlayParentActions()
            ->label('Add')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->form([
                Select::make('job_id')
                    ->label('Job')
                    ->options(fn () => Job::query()->where('is_archived', false)->orderBy('position_name')->pluck('position_name', 'id'))
                    ->searchable()
                    ->required()
                    ->rules(fn (): array => [
                        Rule::exists('jobs', 'id')
                            ->where('account_id', auth()->user()->account_id)
                            ->where('is_archived', false),
                    ]),
            ])
            ->modalHeading('Add candidate to job')
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);
                Gate::authorize('create', JobMatch::class);

                app(MatchService::class)->addToJob(
                    $record->getKey(),
                    Job::query()->findOrFail($data['job_id']),
                );
            });
    }

    private static function editEmployeeDetailsAction(): Action
    {
        return Action::make('editEmployeeDetails')
            ->overlayParentActions()
            ->label('Edit')
            ->icon('heroicon-o-pencil-square')
            ->visible(fn (Candidate $record): bool => self::latestMatch($record) !== null && (auth()->user()?->can('update', $record) ?? false))
            ->form([
                Select::make('employment_status')->options(EmploymentStatus::options())->native(false),
            ])
            ->fillForm(fn (Candidate $record): array => [
                'employment_status' => self::latestMatch($record)?->employment_status?->value,
            ])
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);

                $match = self::latestMatch($record);

                if (! $match) {
                    throw ValidationException::withMessages([
                        'employment_status' => 'Add the candidate to a job before editing employee details.',
                    ]);
                }

                $match->forceFill(['employment_status' => $data['employment_status'] ?? null])->save();
            });
    }

    private static function editPhotoAction(): Action
    {
        return Action::make('editPhoto')
            ->overlayParentActions()
            ->label('Edit photo')
            ->icon('heroicon-o-pencil-square')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->form([
                FileUpload::make('photo_path')
                    ->label('Choose file')
                    ->image()->acceptedFileTypes(Attachment::PICTURES)
                    ->avatar()
                    ->disk(Attachment::DISK)
                    ->visibility('private')
                    ->directory('candidates')
                    ->maxSize(2048),
            ])
            ->fillForm(fn (Candidate $record): array => ['photo_path' => $record->photo_path])
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);

                $record->forceFill([
                    'photo_path' => $data['photo_path'] ?? null,
                    'updated_by' => auth()->id(),
                ])->save();
            });
    }

    private static function manageTagsAction(): Action
    {
        return Action::make('manageTags')
            ->overlayParentActions()
            ->label('+ Tags')
            ->icon('heroicon-o-plus')
            ->color('info')
            ->visible(fn (Candidate $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->form([
                Select::make('tags')
                    ->label('Tags')
                    ->multiple()
                    ->searchable()
                    ->options(fn () => Tag::query()->where('entity_type', 'candidate')->orderBy('name')->pluck('name', 'id'))
                    ->rules(fn (): array => [
                        'array',
                        Rule::exists('tags', 'id')
                            ->where('account_id', auth()->user()->account_id)
                            ->where('entity_type', 'candidate'),
                    ])
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(100),
                    ])
                    ->createOptionUsing(fn (array $data): int => Tag::query()->firstOrCreate([
                        'account_id' => auth()->user()->account_id,
                        'entity_type' => 'candidate',
                        'name' => $data['name'],
                    ])->getKey()),
            ])
            ->fillForm(fn (Candidate $record): array => [
                'tags' => $record->tags()->pluck('tags.id')->all(),
            ])
            ->action(function (array $data, Candidate $record): void {
                Gate::authorize('update', $record);

                $record->tags()->sync($data['tags'] ?? []);
                $record->forceFill(['updated_by' => auth()->id()])->save();
            });
    }

    private static function latestMatch(Candidate $record): ?JobMatch
    {
        $record->loadMissing(['matches.job.organization', 'matches.stage', 'matches.owner']);

        return $record->matches
            // A hire comes before any later application that has not led to one.
            ->sortByDesc(fn (JobMatch $match): array => [
                $match->hired_at !== null && ! $match->is_dropped,
                $match->hired_at?->getTimestamp() ?? $match->updated_at?->getTimestamp() ?? 0,
            ])
            ->first();
    }

    private static function resumeAddedAt(Candidate $record): string
    {
        $resume = $record->attachments()
            ->where('kind', 'resume')
            ->latest('uploaded_at')
            ->first();

        return $resume?->uploaded_at?->format('Y-m-d H:i') ?? 'No resume added yet';
    }

    /**
     * @param  class-string  $manager
     */
    private static function relationTab(string $label, string $icon, string $manager, Candidate $candidate): Tab
    {
        return Tab::make($label)
            ->icon($icon)
            ->schema([
                Livewire::make($manager, [
                    'ownerRecord' => $candidate,
                    'pageClass' => ViewCandidate::class,
                ])->key("candidate-slide-over-{$label}-{$candidate->getKey()}"),
            ]);
    }
}
