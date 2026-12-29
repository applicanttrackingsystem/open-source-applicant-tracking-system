<?php

namespace Tests\Feature;

use App\Enums\GuestStatus;
use App\Filament\Pages\Administration\MailSettingsPage;
use App\Filament\Resources\Activities\CalendarSync;
use App\Models\Activity;
use App\Models\CareerPage;
use App\Models\Contact;
use App\Models\Job;
use App\Models\User;
use App\Services\GuestInvitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuestAndFeedTest extends TestCase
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

    private function guest(string $level = 'all'): array
    {
        $job = Job::query()->whereHas('matches')->whereNotNull('organization_id')->firstOrFail();
        $contact = Contact::query()->create([
            'account_id' => $job->account_id, 'organization_id' => $job->organization_id, 'full_name' => 'Gita Guest', 'display_name' => 'Gita Guest',
            'email' => 'gita@example.test', 'guest_status' => GuestStatus::Invited, 'created_by' => $this->admin->id, 'owner_id' => $this->admin->id,
        ]);
        $contact->guestAccess()->create(['access_level' => $level, 'job_id' => $level === 'all' ? null : $job->id, 'can_see_notes' => false, 'can_see_attachments' => false]);

        return [$contact, $job];
    }

    public function test_a_guest_sees_the_shared_job_without_private_details(): void
    {
        [$contact, $job] = $this->guest();
        $candidate = $job->matches()->where('is_dropped', false)->firstOrFail()->candidate;
        $link = app(GuestInvitations::class)->link($contact);
        auth()->logout();

        $this->get($link)->assertOk()
            ->assertSee($job->position_name)
            ->assertSee($candidate->full_name)
            ->assertDontSee($candidate->email);

        $this->assertSame(GuestStatus::Active, $contact->fresh()->guest_status);
    }

    public function test_a_guest_link_cannot_be_changed_and_dies_with_the_access(): void
    {
        [$contact] = $this->guest();
        $link = app(GuestInvitations::class)->link($contact);
        auth()->logout();

        $this->get('/guest/'.$contact->id)->assertForbidden();
        $this->get(str_replace('/guest/'.$contact->id, '/guest/'.($contact->id + 1), $link))->assertForbidden();

        $contact->update(['guest_status' => GuestStatus::Disabled]);
        $this->get($link)->assertForbidden();
    }

    public function test_the_job_feed_lists_published_jobs_only(): void
    {
        $job = Job::query()->orderBy('id')->firstOrFail();
        Job::query()->whereKeyNot($job->id)->update(['is_published' => false]);
        $job->update(['is_published' => true, 'status' => 'active', 'position_name' => 'Cook & <Baker>']);
        CareerPage::query()->create(['account_id' => $job->account_id, 'is_enabled' => true, 'slug' => 'acme']);
        auth()->logout();

        $xml = simplexml_load_string($this->get('/careers/acme/feed.xml')->assertOk()->getContent());

        $this->assertSame('Cook & <Baker>', (string) $xml->job[0]->title);
        $this->assertCount(1, $xml->job);
    }

    public function test_the_calendar_address_works_only_with_its_current_token(): void
    {
        Activity::query()->create([
            'account_id' => $this->admin->account_id, 'title' => 'Call, then notes', 'type' => 'call', 'starts_at' => now()->addDay(),
            'duration_minutes' => 30, 'status' => 'open', 'priority' => 'medium', 'created_by' => $this->admin->id,
        ]);
        $old = CalendarSync::link();
        auth()->logout();

        $this->get($old)->assertOk()->assertSee('SUMMARY:Call\, then notes', false);

        $this->actingAs($this->admin->refresh());
        CalendarSync::link(reset: true);
        auth()->logout();

        $this->get($old)->assertNotFound();
    }

    public function test_the_mail_password_is_stored_encrypted_and_not_sent_back(): void
    {
        Livewire::test(MailSettingsPage::class)
            ->fillForm(['host' => 'smtp.example.test', 'port' => 587, 'username' => 'mailer', 'password' => 'plain-secret-value', 'from_address' => 'jobs@example.test'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSet('data.password', null);

        $saved = $this->admin->account->refresh()->setting('mail');
        $this->assertSame('smtp.example.test', $saved['host']);
        $this->assertNotSame('plain-secret-value', $saved['password']);
    }
}
