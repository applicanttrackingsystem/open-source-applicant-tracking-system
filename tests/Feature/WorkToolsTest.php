<?php

namespace Tests\Feature;

use App\Filament\Pages\DuplicateCandidates;
use App\Filament\Resources\Candidates\Actions\MassEmail;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Filament\Resources\Jobs\RelationManagers\JobMatchesRelationManager;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Scorecard;
use App\Models\User;
use App\Services\CandidateMerge;
use App\Services\MatchService;
use App\Support\DisplayPreferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class WorkToolsTest extends TestCase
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

    private function colleague(string $email, array $preferences = []): User
    {
        $user = $this->admin->replicate();
        $user->fill(['email' => $email, 'name' => 'Ravi Rao', 'first_name' => 'Ravi', 'last_name' => 'Rao', 'preferences' => $preferences])->save();

        return $user;
    }

    public function test_merging_moves_everything_and_archives_the_duplicate(): void
    {
        $keep = Candidate::query()->whereHas('matches')->firstOrFail();
        $copy = $keep->replicate(['reference']);
        $copy->fill(['reference' => 'CANDCOPY1', 'phone' => '+91 99999 11111'])->save();
        $keep->update(['phone' => null]);
        $copy->notes()->create(['account_id' => $copy->account_id, 'created_by' => $this->admin->id, 'body' => 'From the copy', 'visibility' => 'private']);
        $job = Job::query()->whereDoesntHave('matches', fn ($q) => $q->where('candidate_id', $keep->id))->firstOrFail();
        app(MatchService::class)->addToJob($copy->id, $job);

        $this->assertContains($copy->id, app(CandidateMerge::class)->duplicates()[$keep->id]['ids']);
        Livewire::test(DuplicateCandidates::class)->assertCanSeeTableRecords([$keep, $copy])
            ->callTableAction('merge', $keep, ['other' => $copy->id]);

        $keep->refresh();
        $this->assertSoftDeleted($copy);
        $this->assertSame('+91 99999 11111', $keep->phone);
        $this->assertTrue($keep->notes()->where('body', 'From the copy')->exists());
        $this->assertTrue($keep->matches()->where('job_id', $job->id)->exists());
    }

    public function test_a_scorecard_is_one_per_person_and_can_be_changed(): void
    {
        $match = JobMatch::query()->where('is_dropped', false)->firstOrFail();
        $ratings = array_fill_keys(array_keys(Scorecard::CRITERIA), 4);
        $tab = Livewire::test(JobMatchesRelationManager::class, ['ownerRecord' => $match->job, 'pageClass' => ViewJob::class]);

        $tab->callTableAction('scorecard', $match, $ratings + ['recommendation' => 'yes'])->assertHasNoTableActionErrors();
        $tab->callTableAction('scorecard', $match, $ratings + ['recommendation' => 'no']);

        $this->assertSame(1, Scorecard::query()->count());
        $this->assertSame('no', Scorecard::query()->first()->recommendation);
    }

    public function test_mass_email_skips_people_who_refused(): void
    {
        config(['mail.default' => 'array']);
        $candidates = Candidate::query()->whereNotNull('email')->limit(3)->get();
        $candidates->first()->update(['email_consent' => 'refused']);

        MassEmail::send($candidates, 'Hello {{candidate.full_name}}', 'Hi {{candidate.full_name}}');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $this->assertSame('Hello '.$candidates[1]->full_name, $messages[0]->getOriginalMessage()->getSubject());
    }

    public function test_notification_choices_are_honoured(): void
    {
        $listening = $this->colleague('ravi@example.test');
        $candidate = Candidate::query()->firstOrFail();

        $candidate->update(['owner_id' => $listening->id]);
        $this->assertSame(1, $listening->notifications()->count());

        $candidate->notes()->create(['account_id' => $candidate->account_id, 'created_by' => $this->admin->id, 'body' => 'Ask @Ravi Rao about this', 'visibility' => 'team']);
        $this->assertSame(2, $listening->notifications()->count());

        $listening->update(['preferences' => ['notifications' => ['app_mentions' => false, 'email_mentions' => false]]]);
        $candidate->notes()->create(['account_id' => $candidate->account_id, 'created_by' => $this->admin->id, 'body' => '@Ravi Rao again', 'visibility' => 'team']);
        $this->assertSame(2, $listening->notifications()->count());
    }

    public function test_dates_follow_the_chosen_format(): void
    {
        $this->assertSame('Y-m-d H:i', DisplayPreferences::dateTime());

        $this->admin->update(['preferences' => ['display' => ['date_format' => 'd/m/Y', 'time_format' => 'g:i A', 'currency' => 'INR']]]);

        $this->assertSame('d/m/Y g:i A', DisplayPreferences::dateTime());
        $this->assertSame('INR', DisplayPreferences::currency());
    }
}
