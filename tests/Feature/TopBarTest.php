<?php

namespace Tests\Feature;

use App\Filament\Pages\Copilot;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\User;
use App\Services\DocumentPreview;
use App\Services\MatchService;
use App\Services\ResumeBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TopBarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_recently_visited_lists_opened_candidate(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        $this->get('/candidates/'.$candidate->id)->assertOk();

        $this->get('/dashboard')->assertOk()->assertSee($candidate->full_name);
        $this->assertSame($candidate->full_name, session('recent_visits')[0]['label']);
    }

    public function test_job_owner_is_notified_when_candidate_is_added(): void
    {
        $other = User::query()->create(['account_id' => $this->admin->account_id, 'name' => 'Second Owner', 'email' => 'second@openats.test', 'password' => 'password']);
        $job = Job::query()->first();
        $job->update(['owner_id' => $other->id]);
        $candidate = Candidate::query()->whereDoesntHave('matches', fn ($q) => $q->where('job_id', $job->id))->firstOrFail();

        app(MatchService::class)->addToJob($candidate->id, $job, $this->admin);

        $this->assertSame(1, $other->notifications()->get()->filter(fn ($n) => str_starts_with($n->data['title'], 'New candidate'))->count());
        $this->assertTrue($other->notifications()->get()->contains(fn ($n) => str_contains($n->data['title'], $job->position_name)));
    }

    public function test_copilot_answers_from_the_database_and_keeps_history(): void
    {
        $count = Candidate::query()->count();

        Livewire::test(Copilot::class)
            ->fillForm(['message' => 'How many candidates are there?'])
            ->call('send')
            ->assertSee("There are {$count} candidates.");

        $this->assertDatabaseCount('copilot_messages', 2);
        $this->get('/copilot')->assertOk()->assertSee('How many candidates are there?');
    }

    public function test_resume_follows_the_saved_resume_settings(): void
    {
        $account = $this->admin->account;
        $account->update(['settings' => ['resume' => [
            'general' => ['show_contact_details' => false],
            'custom' => ['sections' => ['skills', 'contact'], 'font' => 'serif'],
        ]]]);

        $resume = app(ResumeBuilder::class)->build(Candidate::query()->firstOrFail(), 'custom');

        $this->assertSame(['skills'], $resume['sections']);
        $this->assertSame('serif', $resume['font']);
    }

    public function test_resume_preview_action_opens_on_candidate_page(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getKey()])
            ->mountAction('resume')
            ->assertSee($candidate->full_name);
    }

    public function test_resume_pdf_download_returns_a_pdf(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getKey()])
            ->callAction('resumePdf', ['version' => 'original'])
            ->assertFileDownloaded();
    }

    public function test_attachment_preview_handles_pdf_docx_and_missing_files(): void
    {
        Storage::fake('local');
        $candidate = Candidate::query()->firstOrFail();

        $zip = new \ZipArchive;
        $docx = Storage::disk('local')->path('resumes/cv.docx');
        @mkdir(dirname($docx), 0777, true);
        $zip->open($docx, \ZipArchive::CREATE);
        $zip->addFromString('word/document.xml', '<w:document><w:p><w:r><w:t>Senior Laravel Developer</w:t></w:r></w:p></w:document>');
        $zip->close();
        Storage::disk('local')->put('resumes/cv.pdf', '%PDF-1.4');

        $make = fn (string $path) => $candidate->attachments()->create([
            'account_id' => 1, 'kind' => 'resume', 'uploaded_by' => $this->admin->id, 'file_name' => basename($path), 'storage_path' => $path, 'uploaded_at' => now(),
        ]);

        $service = app(DocumentPreview::class);

        $this->assertSame('pdf', $service->describe($make('resumes/cv.pdf'))['mode']);
        $docxPreview = $service->describe($make('resumes/cv.docx'));
        $this->assertSame('docx', $docxPreview['mode']);
        $this->assertStringContainsString('Senior Laravel Developer', $docxPreview['text']);
        $this->assertSame('missing', $service->describe($make('resumes/gone.pdf'))['mode']);
    }
}
