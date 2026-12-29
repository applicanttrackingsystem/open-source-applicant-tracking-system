<?php

namespace Tests\Feature;

use App\Models\CopilotConversation;
use App\Models\User;
use App\Services\CopilotContext;
use App\Services\CopilotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Asks a real local Ollama model the recruiter questions and saves the answers
 * for a person to read. Skipped unless a model is named:
 *
 *   COPILOT_LIVE_MODEL=phi4:latest php artisan test --filter=CopilotLiveModel
 *
 * Output: storage/app/copilot-eval/<model>.md
 *
 * Results on 2026-12-28, "Evaluate how well Rahul Verma fits the role of Senior
 * Backend Engineer" (7 years; job needs 5+ years PHP/Laravel, Mumbai):
 *
 *   llama3.2:latest   8s  Vague. Says requirements are missing although given.
 *                         An earlier run also said 7 is less than 5+.
 *   gemma3:4b        62s  Treats 7 years as 7 years of PHP/Laravel, which the
 *                         data does not say. Notes Pune / Mumbai.
 *   phi4:latest      19s  Correct: years met, PHP/Laravel unknown, location.
 *   gemma4:latest    31s  Correct: same three points, shortest.
 *
 * The first three of those runs did not mention the pipeline stage.
 * Strengths and weaknesses: phi4 refused until the instructions allowed an
 * assessment of the data, so keep that sentence in CopilotService.
 * One run each, so treat it as a first impression, not a benchmark.
 */
class CopilotLiveModelTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTIONS = [
        'Evaluate how well Rahul Verma fits the role of Senior Backend Engineer.',
        'Summarize the profile of Rahul Verma.',
        'What is Rahul Verma\'s expected salary?',
        'List the strengths and weaknesses of Rahul Verma.',
    ];

    public function test_save_real_model_answers(): void
    {
        $model = getenv('COPILOT_LIVE_MODEL');

        if (! $model) {
            $this->markTestSkipped('Set COPILOT_LIVE_MODEL to run against a local Ollama model.');
        }

        $this->seed();
        $admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $admin->account->update(['settings' => ['ai' => ['provider' => 'ollama', 'model' => $model, 'url' => 'http://localhost:11434', 'key' => null]]]);
        $this->actingAs($admin->fresh());

        $report = "# {$model}, ".now()->toDateTimeString()."\n";

        foreach (self::QUESTIONS as $question) {
            $context = app(CopilotContext::class);
            $answer = app(CopilotService::class)->answer(new CopilotConversation, $question, null, $context->describe($context->namedIn($question)));
            $this->assertStringNotContainsString('did not answer', $answer, $question);
            $report .= "\n## {$question}\n\n{$answer}\n";
        }

        $directory = storage_path('app/copilot-eval');
        is_dir($directory) || mkdir($directory, 0755, true);
        file_put_contents($directory.'/'.str_replace([':', '/'], '-', $model).'.md', $report);
    }
}
