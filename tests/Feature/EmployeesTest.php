<?php

namespace Tests\Feature;

use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\User;
use App\Services\MatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private JobMatch $match;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);

        $candidate = Candidate::query()->create(['full_name' => 'Hired Person', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);
        $job = Job::query()->firstOrFail();
        app(MatchService::class)->addToJob($candidate->id, $job);
        $this->match = JobMatch::query()->where('candidate_id', $candidate->id)->where('job_id', $job->id)->firstOrFail();
        $stage = $job->pipeline->stages()->where('key_stage', 'placed')->firstOrFail();
        app(MatchService::class)->move($this->match, $stage, auth()->user());
        $this->match->refresh();
    }

    /* Rule: agency gets a person-first Employees lens of the people it has placed. */
    public function test_agency_lists_current_employees(): void
    {
        $this->admin->account->update(['account_type' => 'agency']);

        Livewire::test(ListEmployees::class)->assertCanSeeTableRecords([$this->match]);
    }

    /* Rule: in company mode the Placements resource already is the people view, so this lens is hidden. */
    public function test_employees_lens_is_hidden_in_company_mode(): void
    {
        $this->admin->account->update(['account_type' => 'company']);

        $this->get('/team')->assertForbidden();
    }

    /* Rule: someone who has left is not a current employee. */
    public function test_former_employees_are_excluded_by_default(): void
    {
        $this->admin->account->update(['account_type' => 'agency']);
        $this->match->forceFill(['left_date' => today()->subDay()])->save();

        Livewire::test(ListEmployees::class)->assertCanNotSeeTableRecords([$this->match]);
    }
}
