<?php

namespace Tests\Feature;

use App\Filament\Pages\Copilot;
use App\Filament\Resources\Organizations\Pages\ListOrganizations;
use App\Models\Candidate;
use App\Models\CopilotConversation;
use App\Models\CopilotSkill;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Shared list toolbar and Copilot basics.
 */
class ListLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    /**
     * Clients list: Refresh, export and view archived work.
     */
    public function test_clients_toolbar_refreshes_exports_and_shows_archived(): void
    {
        Livewire::test(ListOrganizations::class)
            ->assertSee('Acme Corporation')
            ->callAction(TestAction::make('refresh')->table())
            ->callAction(TestAction::make('export')->table())
            ->assertFileDownloaded()
            ->callAction(TestAction::make('viewArchived')->table())
            ->assertDontSee('Acme Corporation');
    }

    /**
     * A message creates a chat; skills can be created and used.
     */
    public function test_copilot_chat_and_skills(): void
    {
        Livewire::test(Copilot::class)
            ->set('message', 'how many candidates')->call('send')
            ->assertSee('There are 6 candidates.')
            ->callAction('createSkill', ['name' => 'Screening', 'instructions' => 'Screen politely.'])
            ->assertHasNoActionErrors()
            ->set('tab', 'skills')
            ->assertSee('Screening')
            ->callAction(TestAction::make('deleteSkill')->arguments(['skill' => CopilotSkill::query()->value('id')]));

        $this->assertSame(0, CopilotSkill::query()->count());
    }

    /**
     * Attached record text has profile data, no contact details.
     */
    public function test_copilot_attaches_records_without_leaking_private_fields(): void
    {
        $candidate = Candidate::query()->where('full_name', 'Rahul Verma')->firstOrFail();

        Livewire::test(Copilot::class)
            ->callAction('attach', ['candidate' => [$candidate->id]])
            ->assertSet('attached', ['candidate:'.$candidate->id])
            ->set('message', 'Summarize this candidate profile.')->call('send')
            ->assertSee('Current position: Backend Engineer')
            ->assertDontSee($candidate->email)
            ->call('regenerate')
            ->assertSee('Current position: Backend Engineer')
            ->call('usePrompt', 'Job', 1)
            ->assertSet('message', 'Write 5 interview questions for this job.')
            ->callAction(TestAction::make('deleteChat')->arguments(['chat' => CopilotConversation::query()->value('id')]));

        $this->assertSame(0, CopilotConversation::query()->count());
    }
}
