<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\CreateCandidate;
use App\Filament\Resources\Candidates\Pages\EditCandidate;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ResumeRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\SocialProfilesRelationManager;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CandidateTabsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Candidate $candidate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->candidate = Candidate::query()->has('matches')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_resume_upload_saves_an_attachment_without_timestamp_columns(): void
    {
        Storage::fake('public');

        Livewire::test(ResumeRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(
                TestAction::make('uploadResume')->table(),
                ['storage_path' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')],
            )
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('attachments', [
            'entity_id' => $this->candidate->id,
            'kind' => 'resume',
        ]);
        $this->assertSame(1, Attachment::query()->where('kind', 'resume')->count());
    }

    public function test_activity_can_be_related_to_a_match(): void
    {
        $match = $this->candidate->matches()->firstOrFail();

        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Screening call',
                'type' => 'call',
                'priority' => 'medium',
                'status' => 'open',
                'starts_at' => now()->addDay()->toDateTimeString(),
                'duration_minutes' => 30,
                'context_type' => 'match',
                'context_id' => $match->id,
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('activities', [
            'title' => 'Screening call',
            'context_type' => 'match',
            'context_id' => $match->id,
        ]);
    }

    public function test_activity_requires_a_match_when_related_to_match(): void
    {
        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Call',
                'type' => 'call',
                'priority' => 'medium',
                'status' => 'open',
                'starts_at' => now()->addDay()->toDateTimeString(),
                'duration_minutes' => 30,
                'context_type' => 'match',
            ])
            ->assertHasActionErrors(['context_id' => 'required']);
    }

    public function test_slide_over_keeps_view_modal_when_add_action_opens(): void
    {
        $component = Livewire::test(ListCandidates::class)
            ->mountAction(TestAction::make('view')->table($this->candidate))
            ->mountAction(TestAction::make('edit_last_name')->schemaComponent('last_name', schema: 'mountedActionSchema0'));

        $this->assertCount(2, $component->get('mountedActions'));
        $this->assertTrue($component->instance()->getMountedAction()->shouldOverlayParentActions());
    }

    public function test_note_and_social_profile_can_be_added(): void
    {
        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), ['body' => 'Strong communicator', 'visibility' => 'team'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('notes', ['body' => 'Strong communicator', 'entity_id' => $this->candidate->id]);

        Livewire::test(SocialProfilesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('createFromEmpty')->table(), ['network' => 'linkedin', 'url' => 'https://linkedin.com/in/test'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('candidate_social_profiles', ['url' => 'https://linkedin.com/in/test']);
    }

    public function test_notes_activities_and_resumes_are_written_to_history(): void
    {
        Storage::fake('public');
        $name = $this->admin->displayName();

        Livewire::test(NotesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), ['body' => 'Logged note', 'visibility' => 'private']);

        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Logged call',
                'type' => 'call',
                'priority' => 'medium',
                'status' => 'open',
                'starts_at' => now()->addDay()->toDateTimeString(),
                'duration_minutes' => 30,
                'context_type' => 'general',
            ]);

        Livewire::test(ResumeRelationManager::class, ['ownerRecord' => $this->candidate, 'pageClass' => ViewCandidate::class])
            ->callAction(TestAction::make('uploadResume')->table(), ['storage_path' => UploadedFile::fake()->create('logged.pdf', 10, 'application/pdf')]);

        $messages = $this->candidate->history()->pluck('details')->pluck('message')->all();

        $this->assertContains($name.' added a note', $messages);
        $this->assertContains($name.' added activity "Logged call"', $messages);
        $this->assertTrue(collect($messages)->contains(fn (string $m): bool => str_starts_with($m, $name.' added resume ')));

        $activity = $this->candidate->activities()->where('title', 'Logged call')->firstOrFail();
        $activity->update(['status' => 'completed']);
        $this->assertContains($name.' marked activity "Logged call" as completed', $this->candidate->history()->pluck('details')->pluck('message')->all());
    }

    public function test_candidate_can_be_created_and_edited_through_the_forms(): void
    {
        Livewire::test(CreateCandidate::class)
            ->fillForm(['full_name' => 'Form Created Candidate', 'email' => 'form.created@example.com'])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Candidate::query()->where('email', 'form.created@example.com')->firstOrFail();

        Livewire::test(EditCandidate::class, ['record' => $created->getRouteKey()])
            ->fillForm(['current_position' => 'QA Lead'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('QA Lead', $created->fresh()->current_position);
    }
}
