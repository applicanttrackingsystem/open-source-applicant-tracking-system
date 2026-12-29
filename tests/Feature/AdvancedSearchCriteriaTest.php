<?php

namespace Tests\Feature;

use App\Filament\Pages\AdvancedSearchCandidates;
use App\Models\Account;
use App\Models\Candidate;
use App\Models\Industry;
use App\Models\Tag;
use App\Models\User;
use App\Services\Search\CandidateSearch;
use App\Services\Search\DescriptionParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Every search criterion against two candidates: one that should be found and
 * one that should not. A criterion that silently does nothing would return both.
 */
class AdvancedSearchCriteriaTest extends TestCase
{
    use RefreshDatabase;

    private Candidate $match;

    private Candidate $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());

        $industry = Industry::query()->firstOrCreate(['name' => 'Aerospace', 'account_id' => auth()->user()->account_id]);
        $base = ['created_by' => auth()->id()];

        $this->match = Candidate::query()->create($base + [
            'full_name' => 'Qq Match', 'email' => 'qq.match@example.com', 'owner_id' => auth()->id(),
            'location' => 'Nagpur, India', 'current_position' => 'Rocket Engineer', 'current_company' => 'Orbit Ltd',
            'industry_id' => $industry->id, 'years_of_experience' => 6, 'university' => 'VNIT', 'gender' => 'female',
            'languages' => ['Marathi'], 'nationalities' => ['Indian'], 'current_salary' => 1000, 'expected_salary' => 2000,
            'source' => 'Referral',
        ]);
        $this->match->experiences()->create(['job_title' => 'Welder', 'employer' => 'Old Works', 'location' => 'Surat']);
        $this->match->educations()->create(['school' => 'City College', 'degree' => 'bachelor', 'specialization' => 'Astrophysics']);
        $tag = Tag::query()->create(['account_id' => auth()->user()->account_id, 'entity_type' => 'candidate', 'name' => 'Hot']);
        $this->match->tags()->attach($tag);

        $this->other = Candidate::query()->create($base + [
            'full_name' => 'Qq Other', 'email' => 'qq.other@example.com', 'owner_id' => User::query()->where('id', '!=', auth()->id())->value('id') ?? auth()->id(),
            'location' => 'Delhi, India', 'current_position' => 'Chef', 'current_company' => 'Food Co',
            'years_of_experience' => 1, 'gender' => 'male', 'languages' => ['Hindi'], 'nationalities' => ['Nepali'],
            'current_salary' => 10, 'expected_salary' => 20, 'source' => 'Import',
        ]);
    }

    public function test_each_criterion_finds_only_the_matching_candidate(): void
    {
        $cases = [
            'location' => ['nagpur'], 'job_titles' => ['rocket'], 'employers' => ['orbit'],
            'industries' => ['Aerospace'], 'job_locations' => ['Surat'], 'years_min' => '5',
            'schools' => ['City College'], 'degrees' => ['bachelor'], 'fields_of_study' => ['astro'],
            'name' => 'Qq Match', 'email' => 'qq.match', 'gender' => 'female', 'languages' => ['Marathi'],
            'nationalities' => ['Indian'], 'current_salary_min' => '500', 'expected_salary_min' => '500',
            'sources' => ['Referral'], 'tags' => ['Hot'],
            // Past job title and employer count as well as the current ones.
            'boolean' => 'welder AND "Old Works"',
        ];

        foreach ($cases as $key => $value) {
            $found = CandidateSearch::query([$key => $value])->whereIn('id', [$this->match->id, $this->other->id])->pluck('id')->all();
            $this->assertSame([$this->match->id], $found, $key);
        }
    }

    public function test_upper_limits_and_exclusions(): void
    {
        foreach (['years_max' => '2', 'current_salary_max' => '50', 'expected_salary_max' => '50', 'location_not' => ['Nagpur']] as $key => $value) {
            $found = CandidateSearch::query([$key => $value])->whereIn('id', [$this->match->id, $this->other->id])->pluck('id')->all();
            $this->assertSame([$this->other->id], $found, $key);
        }
    }

    public function test_criteria_combine_and_values_inside_one_are_alternatives(): void
    {
        $this->assertSame(2, CandidateSearch::query(['location' => ['Nagpur', 'Delhi'], 'name' => 'Qq'])->count());
        $this->assertSame(0, CandidateSearch::query(['location' => ['Nagpur'], 'job_titles' => ['Chef']])->count());
    }

    /* Rule: % and _ are ordinary characters, never wildcards. */
    public function test_wildcard_characters_are_not_expanded(): void
    {
        $this->assertSame(0, CandidateSearch::query(['name' => '%'])->count());
        $this->assertSame(0, CandidateSearch::query(['boolean' => '_'])->count());
    }

    /* Rule: owner filter cannot reach another account's candidates. */
    public function test_search_stays_inside_the_account(): void
    {
        $account = Account::query()->create(['name' => 'Elsewhere']);
        Candidate::query()->withoutGlobalScopes()->whereKey($this->other->id)->update(['account_id' => $account->id]);

        $this->assertSame([$this->match->id], CandidateSearch::query(['name' => 'Qq'])->pluck('id')->all());
    }

    public function test_every_criteria_button_saves_what_was_entered(): void
    {
        $page = Livewire::test(AdvancedSearchCandidates::class)->set('mode', 'criteria');

        foreach ([
            'skillsCriteria' => ['skills_preferred' => ['PHP']],
            'locationCriteria' => ['location' => ['Nagpur']],
            'experienceCriteria' => ['years_min' => 5],
            'educationCriteria' => ['degrees' => ['bachelor']],
            'detailsCriteria' => ['name' => 'Qq'],
            'salaryCriteria' => ['current_salary_min' => 500],
            'atsCriteria' => ['sources' => ['Referral']],
        ] as $action => $data) {
            $page->callAction($action, $data)->assertHasNoActionErrors();
        }

        $page->call('search')->assertCanSeeTableRecords([$this->match])->assertCanNotSeeTableRecords([$this->other]);
    }

    public function test_keyword_rules_read_each_example(): void
    {
        config(['services.copilot.anthropic_key' => null]);
        $titles = ['Software engineer', 'Business Analyst', 'Project Manager', 'Account Executive', 'Finance Manager'];

        foreach (AdvancedSearchCandidates::EXAMPLES as $index => $example) {
            $criteria = app(DescriptionParser::class)->parse($example)['criteria'];
            $this->assertSame([$titles[$index]], $criteria['job_titles'] ?? null, $example);
        }
    }
}
