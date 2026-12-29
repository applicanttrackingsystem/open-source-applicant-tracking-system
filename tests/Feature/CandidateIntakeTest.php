<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Actions\CreateCandidateActions;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Skill;
use App\Models\User;
use App\Services\CandidateIntake;
use App\Services\JobRecommendations;
use App\Services\ResumeParser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    /*
     * Rule: name, email, phone and known skills are read from resume text.
     * Expected: all four found; a skill that does not exist is not invented.
     */
    public function test_resume_text_gives_name_email_phone_and_known_skills(): void
    {
        $skill = Skill::query()->create(['account_id' => auth()->user()->account_id, 'name' => 'Terraform']);

        $details = app(ResumeParser::class)->parse("ASHA PATIL\nDevOps Engineer\nasha@example.com | +91 98765 43210\nSkills: Terraform, Cobol", 'x.pdf');

        $this->assertSame(['Asha Patil', 'asha@example.com', '+91 98765 43210', [$skill->id]], [$details['full_name'], $details['email'], $details['phone'], $details['skill_ids']]);
    }

    /*
     * Rule: a resume with no readable text still creates a candidate, named from
     * the file, with the file kept as the resume.
     */
    public function test_an_uploaded_resume_becomes_a_candidate_with_that_file_attached(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('resumes/abc.pdf', 'not really a pdf');

        $result = app(CandidateIntake::class)->fromResumes(['resumes/abc.pdf'], ['resumes/abc.pdf' => 'Ravi_Kumar_resume.pdf']);

        $this->assertCount(1, $result['created']);
        $this->assertSame('Ravi Kumar', $result['created'][0]->full_name);
        $this->assertSame(1, $result['created'][0]->attachments()->where('kind', 'resume')->count());
    }

    /*
     * Rule: CSV and JSON import skip rows without a name, with a bad email, or with
     * an email already known. Existing records are never overwritten.
     */
    public function test_import_creates_valid_rows_and_skips_the_rest(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'c').'.csv';
        file_put_contents($csv, "Full Name,Email,Position\nMeera Nair,meera@example.com,Analyst\n,no-name@example.com,\nBad Mail,nope,\nMeera Again,meera@example.com,\n");
        $json = tempnam(sys_get_temp_dir(), 'j').'.json';
        file_put_contents($json, json_encode([['name' => 'Arjun Rao', 'email' => 'arjun@example.com', 'owner_id' => 999]]));

        $fromCsv = app(CandidateIntake::class)->fromFile($csv);
        $fromJson = app(CandidateIntake::class)->fromFile($json);

        $this->assertCount(1, $fromCsv['created']);
        $this->assertSame(3, $fromCsv['skipped']);
        $this->assertSame('Analyst', $fromCsv['created'][0]->current_position);
        $this->assertSame('Arjun Rao', $fromJson['created'][0]->full_name);
        // Columns outside the allowed list are ignored.
        $this->assertSame(auth()->id(), $fromJson['created'][0]->owner_id);
    }

    /* Rule: candidates created from a job page are added to that job. */
    public function test_intake_from_a_job_adds_the_candidate_to_the_job(): void
    {
        $job = Job::query()->firstOrFail();

        $candidate = app(CandidateIntake::class)->create(['full_name' => 'Kiran Shah'], $job);

        $this->assertTrue($candidate->matches()->where('job_id', $job->id)->exists());
    }

    /* Rule: job recommendations only list open jobs the candidate is not on. */
    public function test_candidate_recommendations_rank_jobs_by_shared_details(): void
    {
        $job = Job::query()->firstOrFail();
        $candidate = Candidate::query()->create(['full_name' => 'Nina Das', 'current_position' => $job->position_name, 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);

        $rows = app(JobRecommendations::class)->jobsFor($candidate);

        $this->assertContains($job->id, $rows->pluck('job.id'));
    }

    /* Rule: the list page offers the form, both resume uploads and file import. */
    public function test_create_candidate_dialog_offers_four_ways(): void
    {
        $this->assertSame(
            ['Complete a form', 'Upload a Resume', 'Upload multiple Resumes', 'Import a JSON or CSV file'],
            array_map(fn ($action) => $action->getLabel(), CreateCandidateActions::options()),
        );
    }

    /* Rule: the Recommendation tab of a candidate opens and lists jobs. */
    public function test_recommendation_tab_opens(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        $this->get('/candidates/'.$candidate->id.'?relation=recommendation')
            ->assertOk()
            ->assertSee('No AI is used.');
    }

    /* Rule: PDF text is read in PHP, so no program has to be installed. */
    public function test_pdf_resume_text_is_read(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'r').'.pdf';
        file_put_contents($path, Pdf::loadHTML('<p>ASHA PATIL</p><p>asha@example.com</p>')->output());

        $details = app(ResumeParser::class)->parse(app(ResumeParser::class)->text($path), 'x.pdf');

        $this->assertSame(['Asha Patil', 'asha@example.com'], [$details['full_name'], $details['email']]);
    }
}
