<?php

namespace Tests\Feature;

use App\Enums\GuestStatus;
use App\Filament\Resources\Activities\Pages\ManageActivities;
use App\Filament\Resources\Administration\Guests\Pages\ManageGuests;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Filament\Resources\Jobs\Pages\CreateJob;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\JobTemplate;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecruitmentCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_contact_can_be_created_from_the_contacts_page(): void
    {
        $organization = Organization::query()->firstOrFail();

        Livewire::test(ManageContacts::class)
            ->callAction(TestAction::make('newContact')->table(), [
                'full_name' => 'Pat Contact',
                'display_name' => 'Pat',
                'organization_id' => $organization->id,
                'email' => 'pat.contact@example.com',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('contacts', ['email' => 'pat.contact@example.com', 'organization_id' => $organization->id]);
    }

    public function test_activity_can_be_created_for_a_candidate_from_the_activities_page(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ManageActivities::class)
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Intro call',
                'type' => 'call',
                'priority' => 'medium',
                'status' => 'open',
                'duration_minutes' => 30,
                'starts_at' => now()->toDateTimeString(),
                'entity_type' => 'candidate',
                'entity_id' => $candidate->id,
            ])
            ->assertHasNoFormErrors();

        $activity = Activity::query()->where('title', 'Intro call')->firstOrFail();
        $this->assertSame($candidate->id, (int) $activity->entity_id);
    }

    public function test_client_can_be_created_from_the_quick_create_modal(): void
    {
        Livewire::test(ListOrganizations::class)
            ->callAction(TestAction::make('quickCreate')->table(), ['name' => 'Quick Client Ltd', 'visibility' => 'public', 'owner_id' => auth()->id()])
            ->assertHasNoFormErrors();

        $client = Organization::query()->where('name', 'Quick Client Ltd')->first();
        $this->assertNotNull($client, 'client row missing');
        $this->assertSame(auth()->id(), (int) $client->owner_id);
    }

    public function test_job_form_is_prefilled_from_a_template(): void
    {
        $template = JobTemplate::query()->create([
            'account_id' => auth()->user()->account_id,
            'name' => 'Backend starter',
            'template_json' => ['position_name' => 'Backend Engineer', 'headcount' => 2],
        ]);

        Livewire::withQueryParams(['template' => $template->id])
            ->test(CreateJob::class)
            ->assertSchemaStateSet(['position_name' => 'Backend Engineer', 'headcount' => 2]);
    }

    public function test_contact_can_be_invited_then_disabled_as_guest(): void
    {
        $organization = Organization::query()->firstOrFail();
        $contact = Contact::query()->create([
            'account_id' => auth()->user()->account_id,
            'organization_id' => $organization->id,
            'full_name' => 'Guest Candidate',
            'display_name' => 'Guest Candidate',
            'email' => 'guest@example.test',
            'owner_id' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        Livewire::test(ManageContacts::class)
            ->callAction(TestAction::make('convertToGuest')->table($contact), ['access_level' => 'all']);
        $this->assertSame(GuestStatus::Invited, $contact->fresh()->guest_status);

        Livewire::test(ManageGuests::class)
            ->assertCanSeeTableRecords([$contact])
            ->callAction(TestAction::make('disable')->table($contact));
        $this->assertSame(GuestStatus::Disabled, $contact->fresh()->guest_status);
    }
}
