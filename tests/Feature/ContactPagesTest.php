<?php

namespace Tests\Feature;

use App\Enums\GuestStatus;
use App\Filament\Resources\Administration\Guests\Pages\ManageGuests;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Filament\Resources\Contacts\Pages\ViewContact;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactPagesTest extends TestCase
{
    use RefreshDatabase;

    private Job $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
        $this->job = Job::query()->whereNotNull('organization_id')->firstOrFail();
    }

    private function contact(): Contact
    {
        Livewire::test(ManageContacts::class)
            ->callTableAction('newContact', data: [
                'full_name' => 'Asha Rao', 'display_name' => 'Asha', 'email' => 'asha@example.com',
                'organization_id' => $this->job->organization_id, 'description' => '<p>Hiring lead</p>',
            ])
            ->assertHasNoTableActionErrors();

        return Contact::query()->where('email', 'asha@example.com')->firstOrFail();
    }

    public function test_list_shows_the_create_button(): void
    {
        $this->get('/contacts')->assertOk()->assertSee('Create Contact and Guest')->assertSee('New Guest');
    }

    public function test_contact_is_created_and_its_page_has_all_tabs(): void
    {
        $contact = $this->contact();

        $this->get('/contacts/'.$contact->id)
            ->assertOk()
            ->assertSee('Asha Rao (Asha)')
            ->assertSeeInOrder(['Summary', 'Inbox', 'Activities', 'Notes', 'Attachments']);

        Livewire::test(ViewContact::class, ['record' => $contact->id])
            ->callAction('addNote', data: ['body' => 'Called', 'visibility' => 'team']);

        $this->assertSame(['Called'], $contact->notes()->pluck('body')->all());
    }

    /* Rule: a guest follows only jobs of their own client, and loses access when moved. */
    public function test_guest_access_and_move(): void
    {
        $contact = $this->contact();
        $page = Livewire::test(ViewContact::class, ['record' => $contact->id])
            ->callAction('convertToGuest', data: ['access_level' => 'specific', 'job_ids' => [$this->job->id]])
            ->assertHasNoActionErrors();

        $this->assertSame(GuestStatus::Invited, $contact->fresh()->guest_status);
        $this->assertSame([$this->job->id], $contact->guestAccess()->pluck('job_id')->all());

        $other = Organization::query()->create(['account_id' => $contact->account_id, 'name' => 'Other Co', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);
        $page->callAction('move', data: ['organization_id' => $other->id]);

        $this->assertSame($other->id, $contact->fresh()->organization_id);
        $this->assertSame(GuestStatus::NotConverted, $contact->fresh()->guest_status);
        $this->assertSame(0, $contact->guestAccess()->count());
    }

    public function test_new_guest_needs_an_email_and_is_recorded_with_access(): void
    {
        $data = ['full_name' => 'Guest One', 'display_name' => 'Guest One', 'organization_id' => $this->job->organization_id, 'access_level' => 'all'];

        Livewire::test(ManageContacts::class)->callTableAction('newGuest', data: $data)->assertHasTableActionErrors(['email']);
        Livewire::test(ManageContacts::class)->callTableAction('newGuest', data: $data + ['email' => 'guest@example.com'])->assertHasNoTableActionErrors();

        $guest = Contact::query()->where('email', 'guest@example.com')->firstOrFail();
        $this->assertSame(GuestStatus::Invited, $guest->guest_status);
        $this->assertSame(['all'], $guest->guestAccess()->pluck('access_level')->all());
    }

    /* Rule: an admin can open a guest's job access (it used to fail on a missing job column). */
    public function test_guest_job_access_can_be_opened(): void
    {
        $contact = $this->contact();
        $contact->update(['guest_status' => GuestStatus::Invited]);

        Livewire::test(ManageGuests::class)
            ->mountTableAction('edit', $contact)
            ->assertHasNoTableActionErrors();
    }

    public function test_link_to_candidate(): void
    {
        $contact = $this->contact();
        $candidate = Candidate::query()->create(['full_name' => 'Linked Person', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);

        Livewire::test(ViewContact::class, ['record' => $contact->id])
            ->callAction('linkCandidate', data: ['linked_candidate_id' => $candidate->id]);

        $this->assertSame($candidate->id, $contact->fresh()->linked_candidate_id);
    }
}
