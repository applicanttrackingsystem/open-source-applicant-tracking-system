<?php

namespace Tests\Feature;

use App\Filament\Pages\Copilot;
use App\Filament\Resources\Jobs\Pages\ListJobs;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use App\Models\CopilotMessage;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Create Job popup and Copilot name lookup.
 *
 * In the popup, position name and client are required,
 * job team is optional, everything else is under Advanced options.
 */
class JobQuickCreateTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.copilot.anthropic_key' => null]);
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function form(): array
    {
        return [TestAction::make('createJob')->table(), TestAction::make('completeForm')];
    }

    /**
     * Empty name and client are rejected.
     * Minimum salary above maximum salary is rejected on both fields.
     */
    public function test_popup_form_requires_name_and_client_and_checks_salary(): void
    {
        Livewire::test(ListJobs::class)
            ->callAction($this->form(), ['position_name' => '', 'organization_id' => null])
            ->assertHasActionErrors(['position_name', 'organization_id']);

        Livewire::test(ListJobs::class)
            ->callAction($this->form(), ['position_name' => 'QA', 'organization_id' => Organization::query()->value('id'), 'min_salary' => 500, 'max_salary' => 100])
            ->assertHasActionErrors(['min_salary', 'max_salary']);
    }

    /**
     * Defaults on create: headcount 1, current user as owner,
     * default pipeline, chosen team attached.
     */
    public function test_quick_create_fills_owner_pipeline_and_team(): void
    {
        JobForm::createFromQuick([
            'position_name' => 'QA Engineer',
            'organization_id' => Organization::query()->value('id'),
            'team' => [$this->admin->id],
        ]);

        $job = Job::query()->where('position_name', 'QA Engineer')->firstOrFail();
        $this->assertSame([1, $this->admin->id], [$job->headcount, $job->owner_id]);
        $this->assertNotNull($job->pipeline_id);
        $this->assertSame([$this->admin->id], $job->team->pluck('id')->all());
    }

    /**
     * Candidate and job named in the text are attached
     * automatically and stay for the next question.
     */
    public function test_copilot_finds_records_by_name_and_keeps_them_for_follow_ups(): void
    {
        Livewire::test(Copilot::class)
            ->set('message', 'Evaluate how well this candidate fits the role.')->call('send')
            ->assertSee('Which candidate and which job do you mean?')
            ->set('message', 'Check Rahul Verma for Senior Backend Engineer')->call('send')
            ->assertSee('Current position: Backend Engineer')
            ->assertSee('Position: Senior Backend Engineer')
            ->set('message', 'What is missing for this job?')->call('send')
            ->assertDontSee('No candidate matches');

        $last = CopilotMessage::query()->where('role', 'assistant')->latest('id')->value('content');
        $this->assertStringContainsString('Rahul Verma', $last);
    }
}
