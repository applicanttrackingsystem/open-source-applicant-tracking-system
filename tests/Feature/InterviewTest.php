<?php

namespace Tests\Feature;

use App\Filament\Interview\AnswerInterview;
use App\Filament\Interview\InterviewAction;
use App\Models\Interview;
use App\Models\JobMatch;
use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InterviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_candidate_answers_once_and_the_answers_become_a_private_note(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $match = JobMatch::query()->firstOrFail();
        $interview = Interview::query()->create(['account_id' => $match->account_id, 'match_id' => $match->id, 'questions' => ['Why this job?'], 'created_by' => $admin->id]);

        $this->get('/interview/'.$interview->id)->assertForbidden();
        $this->get(InterviewAction::link($interview))->assertOk()->assertSee('Why this job?');

        Livewire::test(AnswerInterview::class, ['interview' => $interview->id])
            ->fillForm(['answer_0' => 'I like the work.'])
            ->call('submit')
            ->assertHasNoFormErrors()
            ->fillForm(['answer_0' => 'Changed my mind.'])
            ->call('submit');

        $notes = Note::query()->where('entity_id', $match->candidate_id)->where('body', 'like', '%Why this job?%')->get();
        $this->assertCount(1, $notes);
        $this->assertStringContainsString('I like the work.', $notes->first()->body);
        $this->assertSame('private', $notes->first()->visibility);
    }
}
