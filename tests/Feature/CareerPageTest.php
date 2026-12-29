<?php

namespace Tests\Feature;

use App\Filament\Career\CareerJob;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\CareerPage;
use App\Models\Job;
use App\Models\JobMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class CareerPageTest extends TestCase
{
    use RefreshDatabase;

    private Job $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake(Attachment::DISK);
        RateLimiter::clear('career-apply:127.0.0.1');

        $this->job = Job::query()->firstOrFail();
        $this->job->update(['is_published' => true, 'status' => 'active', 'is_archived' => false]);
        CareerPage::query()->updateOrCreate(['account_id' => $this->job->account_id], ['is_enabled' => true, 'slug' => 'acme']);
        auth()->logout();
    }

    private function apply(string $email, string $website = ''): Testable
    {
        $page = Livewire::test(CareerJob::class, ['slug' => 'acme', 'job' => $this->job->id]);

        return $page->set('website', $website)
            ->fillForm([
                'full_name' => 'Asha Nair',
                'email' => $email,
                'resume' => UploadedFile::fake()->create('asha.pdf', 20, 'application/pdf'),
                'answer' => $page->get('first') + $page->get('second'),
                'consent' => true,
            ])
            ->call('apply');
    }

    public function test_only_published_active_jobs_are_public(): void
    {
        $this->get('/careers/acme')->assertOk()->assertSee($this->job->position_name);

        $this->job->update(['is_published' => false]);

        $this->get('/careers/acme')->assertOk()->assertDontSee($this->job->position_name);
        $this->get('/careers/acme/'.$this->job->id)->assertNotFound();
    }

    public function test_a_switched_off_career_page_does_not_exist(): void
    {
        CareerPage::query()->update(['is_enabled' => false]);

        $this->get('/careers/acme')->assertNotFound();
    }

    public function test_applying_creates_the_candidate_on_the_job(): void
    {
        $this->apply('asha@example.test')->assertHasNoFormErrors()->assertSet('sent', true);

        $candidate = Candidate::query()->where('email', 'asha@example.test')->firstOrFail();
        $this->assertSame('Career Page', $candidate->source);
        $this->assertSame($this->job->account_id, $candidate->account_id);
        $this->assertSame(1, $candidate->attachments()->count());
        $this->assertTrue(JobMatch::query()->where('candidate_id', $candidate->id)->where('job_id', $this->job->id)->exists());
    }

    /* Rule: knowing an email address must not let a visitor rewrite that record. */
    public function test_an_existing_candidate_is_not_overwritten(): void
    {
        $known = Candidate::query()->whereNotNull('email')->firstOrFail();
        $name = $known->full_name;

        $this->apply($known->email)->assertSet('sent', true);

        $this->assertSame($name, $known->fresh()->full_name);
        $this->assertSame(1, Candidate::query()->where('email', $known->email)->count());
    }

    public function test_bots_and_floods_are_turned_away(): void
    {
        $this->apply('bot@example.test', 'http://spam.test');
        $this->assertFalse(Candidate::query()->where('email', 'bot@example.test')->exists());

        for ($i = 0; $i < CareerJob::APPLICATIONS_PER_HOUR; $i++) {
            $this->apply("person{$i}@example.test");
        }

        $this->apply('late@example.test')->assertHasErrors('data.email');
        $this->assertFalse(Candidate::query()->where('email', 'late@example.test')->exists());
    }
}
