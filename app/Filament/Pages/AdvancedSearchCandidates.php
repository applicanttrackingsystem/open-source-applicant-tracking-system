<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\User;
use App\Services\Search\CandidateSearch;
use App\Services\Search\DescriptionParser;
use App\Support\LocationSuggestions;
use App\Support\Options;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class AdvancedSearchCandidates extends Page implements HasTable
{
    use InteractsWithTable;

    public const BOOLEAN_EXAMPLE = 'Boolean Keyword Example: "Project Manager" AND (Finance OR Accounting)';

    public const EXAMPLES = [
        'Software engineers with 3-7 years of experience in fintech who are proficient in Python, SQL, and Node.js.',
        'Business Analysts with Agile and Scrum experience working in fintech companies.',
        'Project Managers experienced in enterprise software and Agile delivery.',
        'Account Executives, skilled in Salesforce and MEDDICC, working in B2B SaaS companies.',
        'Finance Managers with 8+ years of experience.',
    ];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationLabel = 'Advanced Search';

    protected static ?string $navigationParentItem = 'Candidates';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'advanced-search/candidates';

    protected static ?string $title = 'Advanced Search';

    protected string $view = 'filament.pages.advanced-search-candidates';

    public string $mode = 'ai';

    public string $description = '';

    /** Kept apart from the criteria: text bound inside an empty list never reaches the server. */
    public string $boolean = '';

    /** @var array<string, mixed> */
    public array $criteria = [];

    public bool $searched = false;

    /** Set after an AI Search, to say how the description was read. */
    public ?bool $readByAi = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('candidates.view');
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function useExample(int $index): void
    {
        $this->description = self::EXAMPLES[$index] ?? '';
    }

    public function aiSearch(): void
    {
        $this->validate(['description' => ['required', 'string', 'max:1000']]);

        $parsed = app(DescriptionParser::class)->parse($this->description);

        if ($parsed['criteria'] === []) {
            Notification::make()->title('Nothing to search for was found in that description')->warning()->send();

            return;
        }

        $this->criteria = $parsed['criteria'];
        $this->readByAi = $parsed['by_ai'];
        $this->mode = 'criteria';
        $this->showResults();
    }

    public function search(): void
    {
        if (CandidateSearch::clean($this->allCriteria()) === []) {
            Notification::make()->title('Add at least one criterion')->warning()->send();

            return;
        }

        $this->showResults();
    }

    public function newSearch(): void
    {
        $this->reset('boolean', 'criteria', 'description', 'searched', 'readByAi', 'mode');
    }

    /** @return array<string, mixed> */
    private function allCriteria(): array
    {
        return [...$this->criteria, 'boolean' => $this->boolean];
    }

    private function showResults(): void
    {
        $this->searched = true;
        $this->resetPage();
        $this->flushCachedTableRecords();
    }

    public function skillsCriteria(): Action
    {
        $suggestions = fn (): array => Skill::query()->orderBy('name')->pluck('name')->all();

        return $this->criteriaAction('skillsCriteria', 'Skills', ['skills_required', 'skills_preferred'], fn (): array => [
            TagsInput::make('skills_required')->label('Required')->suggestions($suggestions)->helperText('Candidates must have all of these.'),
            TagsInput::make('skills_preferred')->label('Preferred')->suggestions($suggestions)->helperText('Candidates with these are listed first.'),
        ]);
    }

    public function locationCriteria(): Action
    {
        return $this->criteriaAction('locationCriteria', 'Location', ['location', 'location_not'], fn (): array => [
            TagsInput::make('location')->label('Is')->suggestions(LocationSuggestions::all()),
            TagsInput::make('location_not')->label('Is not')->suggestions(LocationSuggestions::all()),
        ]);
    }

    public function experienceCriteria(): Action
    {
        return $this->criteriaAction('experienceCriteria', 'Experience', ['job_titles', 'employers', 'industries', 'job_locations', 'years_min', 'years_max'], fn (): array => [
            TagsInput::make('job_titles')->label('Job title'),
            TagsInput::make('employers')->label('Employer'),
            TagsInput::make('industries')->label('Job industry'),
            TagsInput::make('job_locations')->label('Job location'),
            TextInput::make('years_min')->label('Years of experience, from')->numeric()->minValue(0)->maxValue(60),
            TextInput::make('years_max')->label('Years of experience, to')->numeric()->minValue(0)->maxValue(60),
        ]);
    }

    public function educationCriteria(): Action
    {
        return $this->criteriaAction('educationCriteria', 'Education', ['schools', 'degrees', 'fields_of_study'], fn (): array => [
            TagsInput::make('schools')->label('School or university'),
            Select::make('degrees')->label('Degree')->options(Options::degrees())->multiple(),
            TagsInput::make('fields_of_study')->label('Field of study'),
        ]);
    }

    public function detailsCriteria(): Action
    {
        return $this->criteriaAction('detailsCriteria', 'Candidate details', ['name', 'email', 'gender', 'languages', 'nationalities'], fn (): array => [
            TextInput::make('name')->maxLength(255),
            TextInput::make('email')->maxLength(255),
            Select::make('gender')->options(Options::genderOptions()),
            TagsInput::make('languages'),
            TagsInput::make('nationalities'),
        ]);
    }

    public function salaryCriteria(): Action
    {
        return $this->criteriaAction('salaryCriteria', 'Salary', ['current_salary_min', 'current_salary_max', 'expected_salary_min', 'expected_salary_max'], fn (): array => [
            TextInput::make('current_salary_min')->label('Current salary, from')->numeric()->minValue(0),
            TextInput::make('current_salary_max')->label('Current salary, to')->numeric()->minValue(0),
            TextInput::make('expected_salary_min')->label('Expected salary, from')->numeric()->minValue(0),
            TextInput::make('expected_salary_max')->label('Expected salary, to')->numeric()->minValue(0),
        ]);
    }

    public function atsCriteria(): Action
    {
        return $this->criteriaAction('atsCriteria', 'ATS details', ['sources', 'owners', 'tags'], fn (): array => [
            Select::make('sources')->label('Source')->options(Options::sources())->multiple(),
            Select::make('owners')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()]))->multiple(),
            Select::make('tags')->options(fn () => Tag::query()->where('entity_type', 'candidate')->orderBy('name')->pluck('name', 'name'))->multiple(),
        ]);
    }

    /**
     * One "+ Skills" style button: it edits its own criteria and shows how many are set.
     *
     * @param  array<int, string>  $keys
     */
    private function criteriaAction(string $name, string $label, array $keys, \Closure $schema): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::Plus)
            ->color('gray')
            ->outlined()
            ->badge(function () use ($keys): ?int {
                $set = CandidateSearch::clean(array_intersect_key($this->criteria, array_flip($keys)));

                return array_sum(array_map(fn ($value) => is_array($value) ? count($value) : 1, $set)) ?: null;
            })
            ->modalHeading($label)
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Apply')
            ->fillForm(fn (): array => array_intersect_key($this->criteria, array_flip($keys)))
            ->schema($schema)
            ->action(function (array $data) use ($keys): void {
                $this->criteria = CandidateSearch::clean([...array_diff_key($this->criteria, array_flip($keys)), ...$data]);

                if ($this->searched) {
                    $this->showResults();
                }
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => CandidateSearch::query($this->allCriteria()))
            ->columns([
                TextColumn::make('full_name')->label('Candidate name')->weight('bold')->color('primary')->sortable()->description(fn (Candidate $record) => $record->current_company),
                TextColumn::make('current_position')->label('Current position')->placeholder('—'),
                TextColumn::make('location')->placeholder('—'),
                TextColumn::make('years_of_experience')->label('Experience')->formatStateUsing(fn ($state) => $state.' yrs')->placeholder('—')->sortable(),
                TextColumn::make('skills.name')->label('Skills')->badge()->limitList(5)->placeholder('—'),
            ])
            ->recordUrl(fn (Candidate $record) => CandidateResource::getUrl('view', ['record' => $record]))
            ->emptyStateIcon('heroicon-o-magnifying-glass')
            ->emptyStateHeading('No Matching Candidates')
            ->emptyStateDescription('Try changing your keywords and search criteria.')
            ->paginated([10, 25, 50]);
    }
}
