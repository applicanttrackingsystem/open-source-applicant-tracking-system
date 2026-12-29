<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Filament\Pages\Copilot;
use App\Filament\Resources\Jobs\Pages\BoardJobs;
use App\Filament\Resources\Jobs\Pages\ListJobs;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Filament\Resources\Jobs\RelationManagers\RecommendationsRelationManager;
use App\Filament\Resources\Jobs\RelationManagers\ReportsRelationManager;
use App\Filament\Resources\Jobs\Schemas\JobForm;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use App\Services\JobRecommendations;
use App\Services\MatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Job list, board and job page: new jobs are Active, the owner is on the team,
 * headcount reads "hired - wanted", and the board has one column per pipeline stage.
 */
class JobPagesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function job(array $data = []): Job
    {
        return JobForm::createFromQuick($data + [
            'position_name' => 'QA Lead',
            'organization_id' => Organization::query()->value('id'),
        ]);
    }

    /** A new job is Active, not published, and its owner is on the job team. */
    public function test_new_job_defaults(): void
    {
        $job = $this->job();

        $this->assertSame(JobStatus::Active, $job->status);
        $this->assertFalse((bool) $job->is_published);
        $this->assertSame([$this->admin->id], $job->team()->pluck('users.id')->all());
    }

    /** List shows "hired - headcount" and salary with its currency. */
    public function test_list_columns(): void
    {
        $this->job(['headcount' => 2, 'min_salary' => 800, 'currency' => 'USD']);

        Livewire::test(ListJobs::class)->assertSee('0 - 2')->assertSee('800 USD');
    }

    /** A job sits under "without candidates" until someone is added. */
    public function test_board_groups_by_furthest_stage(): void
    {
        $job = $this->job();
        $board = Livewire::test(BoardJobs::class)->assertSee('Jobs without candidates');
        $this->assertTrue($board->instance()->columns()['Jobs without candidates']->contains($job));

        app(MatchService::class)->addToJob(Candidate::query()->value('id'), $job);
        $columns = Livewire::test(BoardJobs::class)->instance()->columns();
        $this->assertFalse($columns['Jobs without candidates']->contains($job));

        Livewire::test(BoardJobs::class)->call('setStatus', $job->id, 'on_hold');
        $this->assertSame(JobStatus::OnHold, $job->fresh()->status);
    }

    /** Ranking needs 250 characters and a place; matched skills are listed. */
    public function test_recommendations(): void
    {
        $job = $this->job();
        $service = app(JobRecommendations::class);
        $this->assertFalse($service->isReady($job));
        Livewire::test(RecommendationsRelationManager::class, ['ownerRecord' => $job, 'pageClass' => ViewJob::class])
            ->assertSee('Job details are incomplete');

        $candidate = Candidate::query()->where('full_name', 'Rahul Verma')->firstOrFail();
        $skill = 'Terraform';
        $candidate->skills()->attach(Skill::query()->firstOrCreate(['name' => $skill])->id);
        $job->update(['location' => $candidate->location, 'description' => str_repeat('We need help. ', 25).$skill]);

        $this->assertTrue($service->isReady($job));
        $this->assertTrue($service->for($job)->contains(fn (array $row) => $row['candidate']->is($candidate)));

        Livewire::test(RecommendationsRelationManager::class, ['ownerRecord' => $job, 'pageClass' => ViewJob::class])
            ->call('add', $candidate->id);
        $this->assertFalse($service->for($job->fresh())->contains(fn (array $row) => $row['candidate']->is($candidate)));
    }

    /** Job page: reports tab, status, ownership, export and Ask AI. */
    public function test_job_page(): void
    {
        $job = $this->job();

        $this->get('/jobs/'.$job->id)->assertSuccessful()->assertSee('Recommendations')->assertSee('Reports')->assertSee('Ask AI');
        Livewire::test(ReportsRelationManager::class, ['ownerRecord' => $job, 'pageClass' => ViewJob::class])
            ->assertSee('Candidates in pipeline');
        Livewire::test(ViewJob::class, ['record' => $job->id])->call('export')->assertFileDownloaded('job-'.$job->reference.'.csv');
        Livewire::withQueryParams(['job' => $job->id])->test(Copilot::class)->assertSet('attached', ['job:'.$job->id]);
    }
}
