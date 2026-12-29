<?php

namespace Tests\Feature;

use App\Filament\Pages\Administration\AiSettingsPage;
use App\Filament\Pages\Copilot;
use App\Models\User;
use App\Support\AiSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\AnonymousAgent;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AI settings (Administration > AI settings).
 *
 * Checked by hand on 2026-12-28 with local Ollama llama3.2:
 * - provider "Ollama": Copilot answered.
 * - provider "OpenAI-compatible", URL http://localhost:11434/v1, no key:
 *   Test connection returned "Connected. The model replied: OK".
 * Hosted providers (Claude, ChatGPT, Gemini and others) were not called.
 */
class AiSettingsTest extends TestCase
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

    /**
     * The API key is stored encrypted, never sent back to the
     * browser, and not reused for another provider.
     */
    public function test_key_is_encrypted_hidden_and_tied_to_its_provider(): void
    {
        Livewire::test(AiSettingsPage::class)
            ->fillForm(['provider' => 'openai', 'key' => 'test-key-123'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSet('data.key', null);

        $account = $this->admin->account->refresh();
        $this->assertStringNotContainsString('test-key-123', json_encode($account->settings));
        $this->assertSame('test-key-123', AiSettings::resolve($account)['key']);

        Livewire::test(AiSettingsPage::class)
            ->assertSet('data.key', null)
            ->assertDontSee('test-key-123')
            ->fillForm(['provider' => 'anthropic'])
            ->call('save')
            ->assertHasErrors('data.key');
    }

    /**
     * Copilot uses the saved provider (model is faked here).
     */
    public function test_copilot_answers_with_the_chosen_provider(): void
    {
        AnonymousAgent::fake(['Answer from the model']);

        Livewire::test(AiSettingsPage::class)
            ->fillForm(['provider' => 'ollama'])
            ->fillForm(['model' => 'llama3.2:latest'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(Copilot::class)
            ->set('message', 'Hello')->call('send')
            ->assertSee('Answer from the model');
    }
}
