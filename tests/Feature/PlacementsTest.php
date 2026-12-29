<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Filament\Resources\Placements\Pages\ListPlacements;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\User;
use App\Services\MatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlacementsTest extends TestCase
{
    use RefreshDatabase;

    private JobMatch $match;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());

        $candidate = Candidate::query()->create(['full_name' => 'Hired Person', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);
        $job = Job::query()->firstOrFail();
        app(MatchService::class)->addToJob($candidate->id, $job);
        $this->match = JobMatch::query()->where('candidate_id', $candidate->id)->where('job_id', $job->id)->firstOrFail();
        $stage = $job->pipeline->stages()->where('key_stage', 'placed')->firstOrFail();
        app(MatchService::class)->move($this->match, $stage, auth()->user());
        $this->match->refresh();
    }

    public function test_hiring_marks_the_person_as_hired(): void
    {
        $this->assertNotNull($this->match->hired_at);
        $this->assertSame(EmploymentStatus::Hired, $this->match->employment_status);
        Livewire::test(ListPlacements::class)->assertCanSeeTableRecords([$this->match]);
    }

    /* Rule: a later application must not hide the employee details of the hire. */
    public function test_profile_keeps_employee_details_after_another_application(): void
    {
        $other = Job::query()->whereKeyNot($this->match->job_id)->firstOrFail();
        $this->travel(1)->days();
        app(MatchService::class)->addToJob($this->match->candidate_id, $other);

        $this->get('/candidates/'.$this->match->candidate_id)->assertSee('Employee Details');
    }

    /* Rule: the list opens on current employees; people who left are under their own filter. */
    public function test_people_who_left_move_to_former_employees(): void
    {
        $this->match->forceFill(['left_date' => today()->subDay()])->save();

        Livewire::test(ListPlacements::class)
            ->assertCanNotSeeTableRecords([$this->match])
            ->filterTable('placement_status', 'left')
            ->assertCanSeeTableRecords([$this->match]);
    }

    public function test_dates_can_be_edited_and_bulk_actions_reach_the_candidate(): void
    {
        Livewire::test(ListPlacements::class)
            ->callTableAction('details', $this->match, data: ['employment_status' => 'probation', 'hired_at' => now(), 'start_date' => today()])
            ->assertHasNoTableActionErrors()
            ->callTableBulkAction('tag', [$this->match], data: ['tags' => ['Onboarding']]);

        $this->assertSame(EmploymentStatus::Probation, $this->match->fresh()->employment_status);
        $this->assertSame(['Onboarding'], $this->match->candidate->tags()->pluck('name')->all());
    }
}
