<?php

namespace Tests\Feature;

use App\Filament\Pages\Copilot;
use App\Models\Candidate;
use App\Models\CopilotConversation;
use App\Models\CopilotMessage;
use App\Models\CopilotSkill;
use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use App\Services\CopilotContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Copilot audit: the rules Copilot must follow.
 *
 * Run: php artisan test --filter=Copilot
 * No AI provider is used here, so answers are fixed and repeatable.
 * Real model answers: see CopilotLiveModelTest.
 */
class CopilotAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.copilot.anthropic_key' => null]);
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function answer(): string
    {
        return CopilotMessage::query()->where('role', 'assistant')->latest('id')->value('content');
    }

    private function userWithoutRole(): User
    {
        $user = User::query()->create([
            'account_id' => $this->admin->account_id,
            'name' => 'No Role',
            'first_name' => 'No',
            'last_name' => 'Role',
            'email' => 'norole@openats.test',
            'password' => str()->random(32),
            'is_active' => true,
        ]);
        $this->assertFalse($user->isAdmin());

        return $user;
    }

    private function id(string $model, string $column, string $value): int
    {
        return $model::query()->where($column, $value)->value('id');
    }

    /**
     * Permissions.
     * Given a user with no role
     * When they ask for counts or search candidates, or attach a record
     * Then no number, name or record text is returned.
     * Found in audit: counts and search used to ignore permissions.
     */
    public function test_a_user_without_permission_gets_no_data(): void
    {
        $this->actingAs($this->userWithoutRole());

        foreach (['how many candidates', 'how many jobs', 'how many matches', 'find Rahul'] as $question) {
            Livewire::test(Copilot::class)->set('message', $question)->call('send');
            $this->assertStringContainsString('does not allow', $this->answer(), $question);
        }

        $context = app(CopilotContext::class);
        $key = 'candidate:'.$this->id(Candidate::class, 'full_name', 'Rahul Verma');
        $this->assertSame([], $context->namedIn('Rahul Verma'));
        $this->assertSame('', $context->describe([$key]));
        Livewire::test(Copilot::class)->set('attached', [$key])->set('message', 'Summarize this candidate profile.')->call('send')
            ->assertDontSee('CodeWorks');
    }

    /**
     * A Viewer role may read totals.
     */
    public function test_viewer_role_can_read(): void
    {
        $viewer = $this->userWithoutRole();
        $viewer->roles()->attach(Role::query()->where('name', 'Viewer')->value('id'));
        $this->actingAs($viewer);

        Livewire::test(Copilot::class)->set('message', 'how many candidates')->call('send');
        $this->assertStringContainsString('There are', $this->answer());
    }

    /**
     * Chips (attached records) belong to one chat.
     * - Reopening a chat restores its chips.
     * - A new chat starts with none.
     * - A removed chip does not come back.
     * Found in audit: chips leaked between chats and removed ones returned.
     */
    public function test_chips_follow_the_chat_and_never_leak_into_another(): void
    {
        $rahul = 'candidate:'.$this->id(Candidate::class, 'full_name', 'Rahul Verma');

        $page = Livewire::test(Copilot::class)->set('message', 'Tell me about Rahul Verma')->call('send')
            ->assertSet('attached', [$rahul]);
        $first = CopilotConversation::query()->latest('id')->value('id');

        $page->call('startNew')->assertSet('attached', [])
            ->set('message', 'how many jobs')->call('send')->assertSet('attached', []);
        $second = CopilotConversation::query()->latest('id')->value('id');

        $page->call('openConversation', $first)->assertSet('attached', [$rahul])
            ->call('openConversation', $second)->assertSet('attached', []);

        // Removing the chip really removes the record from the next question.
        $page->call('openConversation', $first)->call('detach', $rahul)
            ->set('message', 'What else is there?')->call('send')->assertSet('attached', []);
    }

    /**
     * Naming a second candidate replaces the first,
     * except when the message says compare, both, also, versus or vs.
     */
    public function test_naming_another_candidate_replaces_unless_comparing(): void
    {
        $other = Candidate::query()->where('full_name', '!=', 'Rahul Verma')->firstOrFail();
        $rahul = 'candidate:'.$this->id(Candidate::class, 'full_name', 'Rahul Verma');

        Livewire::test(Copilot::class)->set('message', 'Rahul Verma')->call('send')
            ->set('message', 'Now '.$other->full_name)->call('send')
            ->assertSet('attached', ['candidate:'.$other->id])
            ->set('message', 'Compare with Rahul Verma')->call('send')
            ->assertSet('attached', ['candidate:'.$other->id, $rahul]);
    }

    /**
     * "This candidate" or "fits the role" without that record
     * asks for the missing one only. The model is not called.
     */
    public function test_it_asks_for_exactly_what_is_missing(): void
    {
        $page = Livewire::test(Copilot::class)->set('message', 'Evaluate how well this candidate fits the role.')->call('send');
        $this->assertStringContainsString('Which candidate and which job', $this->answer());

        $page->set('message', 'Rahul Verma: evaluate how well this candidate fits the role.')->call('send');
        $this->assertStringStartsWith('Which job do you mean', $this->answer());
    }

    /**
     * Name lookup matches whole words
     * ("Java" is not "JavaScript") and ignores archived jobs.
     */
    public function test_names_match_whole_words_and_skip_archived(): void
    {
        $context = app(CopilotContext::class);
        $job = Job::query()->firstOrFail();
        $job->update(['position_name' => 'Java']);

        $this->assertSame([], $context->namedIn('We need JavaScript people'));
        $this->assertSame(['job:'.$job->id], $context->namedIn('Who fits the Java opening?'));

        $job->forceFill(['is_archived' => true])->save();
        $this->assertSame([], $context->namedIn('Who fits the Java opening?'));
    }

    /**
     * Never sent to a model:
     * email, phone, current and expected salary, job salary.
     * Free text such as descriptions is sent as written.
     */
    public function test_private_fields_never_reach_the_context(): void
    {
        $candidate = Candidate::query()->where('full_name', 'Rahul Verma')->firstOrFail();
        $candidate->update(['email' => 'secret@example.test', 'phone' => '999000111', 'current_salary' => 4242424, 'expected_salary' => 5353535]);
        Job::query()->firstOrFail()->update(['min_salary' => 6464646]);

        $text = app(CopilotContext::class)->describe(['candidate:'.$candidate->id, 'job:'.Job::query()->value('id')]);

        foreach (['secret@example.test', '999000111', '4242424', '5353535', '6464646'] as $private) {
            $this->assertStringNotContainsString($private, $text);
        }
    }

    /**
     * Another user cannot read a chat or delete a skill.
     */
    public function test_another_users_chat_and_skill_are_protected(): void
    {
        $chat = CopilotConversation::query()->create(['user_id' => $this->admin->id, 'title' => 'private']);
        $skill = CopilotSkill::query()->create(['name' => 'Mine', 'instructions' => 'x', 'created_by' => $this->admin->id]);
        $this->actingAs($this->userWithoutRole());

        Livewire::test(Copilot::class)->set('conversationId', $chat->id)->assertDontSee('private');
        Livewire::test(Copilot::class)->callAction('deleteSkill', arguments: ['skill' => $skill->id])->assertForbidden();
        $this->assertNotNull($skill->fresh());
    }

    /**
     * A candidate's real job matches are sent, even with no job attached.
     * Found live: the model said "matched to two jobs" for a candidate with one.
     */
    public function test_candidate_matches_are_given_so_the_model_need_not_guess(): void
    {
        $candidate = Candidate::query()->whereHas('matches')->firstOrFail();
        $text = app(CopilotContext::class)->describe(['candidate:'.$candidate->id]);

        $this->assertSame($candidate->matches()->count(), substr_count($text, 'Pipeline: '));

        $candidate->matches()->delete();
        $this->assertStringContainsString('is not matched to any job', app(CopilotContext::class)->describe(['candidate:'.$candidate->id]));
    }

    /**
     * Blank or over 4000 characters: rejected, no chat created.
     */
    public function test_empty_and_oversized_messages_are_rejected(): void
    {
        Livewire::test(Copilot::class)->set('message', '   ')->call('send')->assertHasErrors('message')
            ->set('message', str_repeat('a', 4001))->call('send')->assertHasErrors('message');
        $this->assertSame(0, CopilotConversation::query()->count());
    }
}
