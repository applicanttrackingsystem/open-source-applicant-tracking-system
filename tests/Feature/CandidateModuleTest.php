<?php

namespace Tests\Feature;

use App\Filament\Pages\AdvancedSearchCandidates;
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
use App\Filament\Resources\Candidates\RelationManagers\SocialProfilesRelationManager;
use App\Filament\Resources\Folders\Pages\ListFolders;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\EmailsRelationManager;
use App\Filament\Resources\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\Job;
use App\Models\Skill;
use App\Models\User;
use App\Services\Search\CandidateSearch;
use App\Services\Search\DescriptionParser;
use App\Support\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Ai;
use Laravel\Ai\AnonymousAgent;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Every page, tab and main action of the candidate module, used the way a person would. */
class CandidateModuleTest extends TestCase
{
    use RefreshDatabase;

    private Candidate $candidate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
        $this->candidate = Candidate::query()->firstOrFail();
    }

    private function manager(string $class): Testable
    {
        return Livewire::test($class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class]);
    }

    public function test_every_page_opens(): void
    {
        $folder = Folder::query()->firstOrCreate(['name' => 'Audit'], ['owner_id' => auth()->id(), 'account_id' => auth()->user()->account_id]);
        $id = $this->candidate->id;

        foreach (['/candidates', '/candidates/create', "/candidates/{$id}", "/candidates/{$id}/edit", '/advanced-search/candidates', '/folders', "/folders/{$folder->id}", '/reports/candidates', '/administration/archive/candidates', '/administration/customization/candidates'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_every_tab_opens(): void
    {
        foreach ([AddressesRelationManager::class, CandidateMatchesRelationManager::class, DependentsRelationManager::class, EducationsRelationManager::class, EmergencyContactsRelationManager::class, ExperiencesRelationManager::class, InterviewsRelationManager::class, ResumeRelationManager::class, SkillsRelationManager::class, SocialProfilesRelationManager::class, ActivitiesRelationManager::class, AttachmentsRelationManager::class, EmailsRelationManager::class, HistoryRelationManager::class, NotesRelationManager::class] as $class) {
            $this->manager($class)->assertOk();
        }
    }

    public function test_create_and_edit_forms_save(): void
    {
        Livewire::test(CreateCandidate::class)
            ->fillForm(['full_name' => 'Audit Person', 'email' => 'audit@example.com', 'phone' => '+91 98765 43210'])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Candidate::query()->where('email', 'audit@example.com')->firstOrFail();

        Livewire::test(EditCandidate::class, ['record' => $person->getKey()])
            ->fillForm(['current_position' => 'Tester'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Tester', $person->fresh()->current_position);
    }

    public function test_each_tab_can_add_a_record(): void
    {
        $cases = [
            [ExperiencesRelationManager::class, 'create', ['job_title' => 'Dev', 'employer' => 'Acme'], 'experiences'],
            [EducationsRelationManager::class, 'create', ['school' => 'MIT', 'degree' => array_key_first(Options::degrees())], 'educations'],
            [AddressesRelationManager::class, 'create', ['line1' => '1 Main Road'], 'addresses'],
            [DependentsRelationManager::class, 'create', ['name' => 'Sam', 'relationship' => 'child'], 'dependents'],
            [EmergencyContactsRelationManager::class, 'create', ['name' => 'Sam', 'relationship' => 'child', 'phone' => '9876543210'], 'emergencyContacts'],
            [SocialProfilesRelationManager::class, 'create', ['network' => array_key_first(Options::socialNetworks()), 'url' => 'https://example.com/me'], 'socialProfiles'],
            [NotesRelationManager::class, 'create', ['body' => 'Audit note'], 'notes'],
            [ActivitiesRelationManager::class, 'create', ['title' => 'Call', 'type' => 'call', 'starts_at' => now()->addDay()->toDateTimeString()], 'activities'],
        ];

        foreach ($cases as [$class, $action, $data, $relation]) {
            $before = $this->candidate->{$relation}()->count();

            // Social, notes and activities offer their button in the empty state first.
            if ($before === 0 && in_array($class, [SocialProfilesRelationManager::class, NotesRelationManager::class, ActivitiesRelationManager::class], true)) {
                $action = 'createFromEmpty';
            }

            $this->manager($class)->callTableAction($action, data: $data)->assertHasNoTableActionErrors();
            $this->assertSame($before + 1, $this->candidate->{$relation}()->count(), $class);
        }
    }

    public function test_skill_can_be_added_and_job_match_moved(): void
    {
        $this->manager(SkillsRelationManager::class)->callTableAction('create', data: ['name' => 'Kubernetes', 'rating' => 7])->assertHasNoTableActionErrors();
        $this->assertTrue($this->candidate->skills()->where('name', 'Kubernetes')->exists());

        $job = Job::query()->whereDoesntHave('matches', fn ($q) => $q->where('candidate_id', $this->candidate->id))->firstOrFail();
        $this->manager(CandidateMatchesRelationManager::class)->callTableAction('addToJob', data: ['job_id' => $job->id])->assertHasNoTableActionErrors();
        $this->assertTrue($this->candidate->matches()->where('job_id', $job->id)->exists());
    }

    public function test_files_can_be_uploaded(): void
    {
        Storage::fake('local');

        foreach ([[ResumeRelationManager::class, 'uploadResume', 'resume'], [AttachmentsRelationManager::class, 'create', null]] as [$class, $action, $kind]) {
            $before = $this->candidate->attachments()->count();
            $this->manager($class)
                ->callTableAction($action, data: ['storage_path' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
                ->assertHasNoTableActionErrors();
            $this->assertSame($before + 1, $this->candidate->attachments()->count(), $class);
        }
    }

    public function test_list_search_filter_and_export(): void
    {
        Livewire::test(ListCandidates::class)
            ->searchTable($this->candidate->full_name)
            ->assertCanSeeTableRecords([$this->candidate])
            ->searchTable('')
            ->filterTable('source', 'Sourced via Form')
            ->assertCanSeeTableRecords([$this->candidate])
            ->callTableAction('export')
            ->assertFileDownloaded();
    }

    /* Rule: AND, OR, NOT, quotes and brackets work; NOT keeps candidates with blank fields. */
    public function test_boolean_keywords(): void
    {
        $make = fn (string $name, ?string $position) => Candidate::query()->create(['full_name' => $name, 'current_position' => $position, 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);
        $finance = $make('Zed One', 'Project Manager Finance');
        $accounting = $make('Zed Two', 'Project Manager Accounting');
        $other = $make('Zed Three', 'Project Manager Marketing');
        $blank = $make('Zed Four', null);

        $names = fn (string $boolean) => CandidateSearch::query(['boolean' => $boolean, 'name' => 'Zed'])->pluck('full_name')->sort()->values()->all();

        $this->assertSame(['Zed One', 'Zed Two'], $names('"Project Manager" AND (Finance OR Accounting)'));
        $this->assertSame(['Zed Four', 'Zed Three', 'Zed Two'], $names('NOT Finance'));
        // A half-typed search must not break.
        $this->assertSame(['Zed Three'], $names('(Marketing OR'));
    }

    /* Rule: all required skills must match; preferred skills only change the order. */
    public function test_skill_criteria_and_page_search(): void
    {
        $skills = fn (array $names) => collect($names)->map(fn ($name) => Skill::query()->firstOrCreate(['account_id' => auth()->user()->account_id, 'name' => $name])->id)->all();
        $make = function (string $name, array $has) use ($skills): Candidate {
            $candidate = Candidate::query()->create(['full_name' => $name, 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);
            $candidate->skills()->sync($skills($has));

            return $candidate;
        };
        $both = $make('Has Both', ['Elixir', 'Haskell']);
        $one = $make('Has One', ['Elixir']);

        $this->assertSame([$both->id, $one->id], CandidateSearch::query(['skills_required' => ['elixir'], 'skills_preferred' => ['Haskell']])->pluck('id')->all());

        Livewire::test(AdvancedSearchCandidates::class)
            ->set('mode', 'criteria')
            ->callAction('skillsCriteria', ['skills_required' => ['Elixir', 'Haskell']])
            ->call('search')
            ->assertCanSeeTableRecords([$both])
            ->assertCanNotSeeTableRecords([$one])
            ->call('newSearch')
            ->assertSet('searched', false)
            ->set('mode', 'criteria')
            ->set('boolean', '"Has One"')
            ->call('search')
            ->assertCanSeeTableRecords([$one])
            ->assertCanNotSeeTableRecords([$both]);
    }

    /* Rule: with no AI provider, a description is read by plain rules. */
    public function test_description_search_without_ai(): void
    {
        config(['services.copilot.anthropic_key' => null]);
        Skill::query()->firstOrCreate(['account_id' => auth()->user()->account_id, 'name' => 'Elixir']);

        Livewire::test(AdvancedSearchCandidates::class)
            ->set('description', 'Backend developers with 3-7 years and Elixir')
            ->call('aiSearch')
            ->assertSet('readByAi', false)
            ->assertSet('criteria.years_min', '3')
            ->assertSet('criteria.years_max', '7')
            ->assertSet('criteria.skills_required', ['Elixir'])
            ->assertSet('criteria.job_titles', ['Backend developer']);
    }

    /* Rule: only the typed sentence goes to the model, and only known keys come back. */
    public function test_description_search_with_ai_keeps_known_keys_only(): void
    {
        Ai::fakeAgent(AnonymousAgent::class, ['```json {"job_titles":["Designer"],"owners":[999],"years_min":2} ```']);
        config(['services.copilot.anthropic_key' => 'test-key']);

        $parsed = app(DescriptionParser::class)->parse('Designers with 2 years');

        $this->assertTrue($parsed['by_ai']);
        $this->assertSame(['job_titles' => ['Designer'], 'years_min' => '2'], $parsed['criteria']);
    }

    public function test_folders_can_be_created_edited_and_listed(): void
    {
        Livewire::test(ListFolders::class)->callTableAction('create', data: ['name' => 'Shortlist'])->assertHasNoTableActionErrors();
        $folder = Folder::query()->where('name', 'Shortlist')->firstOrFail();

        Livewire::test(ListFolders::class)->assertCanSeeTableRecords([$folder]);

        Livewire::test(ListCandidates::class)->callTableBulkAction('addToFolder', [$this->candidate], data: ['folder_id' => $folder->id]);
        $this->assertTrue($folder->candidates()->whereKey($this->candidate->id)->exists());
    }

    /* Rule: files are private, keep their real name, and are removed with their record. */
    public function test_resume_is_private_and_removed_with_its_record(): void
    {
        Storage::fake('local');

        $this->manager(ResumeRelationManager::class)
            ->callTableAction('uploadResume', data: ['storage_path' => UploadedFile::fake()->create('My CV.pdf', 100, 'application/pdf')])
            ->assertHasNoTableActionErrors();

        $file = $this->candidate->attachments()->latest('id')->firstOrFail();

        $this->assertSame('My CV.pdf', $file->file_name);
        $this->assertNotNull($file->size_bytes);
        Storage::disk('local')->assertExists($file->storage_path);
        $this->assertStringContainsString('expiration=', $file->url());

        $file->delete();
        Storage::disk('local')->assertMissing($file->storage_path);
    }
}
