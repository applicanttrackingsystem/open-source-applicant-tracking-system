<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Ai;
use Laravel\Ai\Messages\Message;
use Throwable;

use function Laravel\Ai\agent;

/** The account's chosen AI provider, stored in accounts.settings with the key encrypted. */
class AiSettings
{
    /** provider => label */
    public const PROVIDERS = [
        'anthropic' => 'Anthropic (Claude)',
        'openai' => 'OpenAI (ChatGPT)',
        'gemini' => 'Google Gemini',
        'ollama' => 'Ollama (runs on your machine)',
        'openrouter' => 'OpenRouter',
        'groq' => 'Groq',
        'mistral' => 'Mistral',
        'deepseek' => 'DeepSeek',
        'xai' => 'xAI (Grok)',
        'openai-compatible' => 'Other OpenAI-compatible server',
    ];

    /** Providers that are reached at an address the admin types. */
    public const NEEDS_URL = ['ollama', 'openai-compatible'];

    /** Providers that work without an API key. */
    public const KEY_OPTIONAL = ['ollama', 'openai-compatible'];

    /** @return array{provider: string, model: ?string, url: ?string, key: ?string}|null */
    public static function resolve(?Account $account): ?array
    {
        $saved = $account?->setting('ai');

        if (filled($saved['provider'] ?? null)) {
            return [
                'provider' => $saved['provider'],
                'model' => $saved['model'] ?? null,
                'url' => $saved['url'] ?? null,
                'key' => filled($saved['key'] ?? null) ? Crypt::decryptString($saved['key']) : null,
            ];
        }

        // Older setups that only set the key in the environment keep working.
        $key = config('services.copilot.anthropic_key');

        return $key ? ['provider' => 'anthropic', 'model' => config('services.copilot.model'), 'url' => null, 'key' => $key] : null;
    }

    /** @param array{provider: ?string, model: ?string, url: ?string, key: ?string} $data */
    public static function save(Account $account, array $data): void
    {
        $settings = $account->settings ?? [];

        if (blank($data['provider'])) {
            unset($settings['ai']);
        } else {
            $settings['ai'] = [
                'provider' => $data['provider'],
                'model' => $data['model'] ?: null,
                'url' => in_array($data['provider'], self::NEEDS_URL) ? ($data['url'] ?: null) : null,
                'key' => filled($data['key']) ? Crypt::encryptString($data['key']) : null,
            ];
        }

        $account->update(['settings' => $settings ?: null]);
    }

    /**
     * Sends one prompt to the configured provider.
     *
     * @param  array{provider: string, model: ?string, url: ?string, key: ?string}  $config
     * @param  array<int, Message>  $history
     */
    public static function ask(array $config, string $instructions, array $history, string $prompt): string
    {
        // A local model can take a while to load the first time.
        set_time_limit(180);

        $provider = Ai::build(array_filter([
            'driver' => $config['provider'],
            'key' => $config['key'] ?? '',
            'url' => $config['url'] ?: config('ai.providers.'.$config['provider'].'.url'),
        ], fn ($value) => $value !== null));

        return trim(agent(instructions: $instructions, messages: $history)
            ->prompt($prompt, provider: $provider->name(), model: $config['model'] ?: null, timeout: 150)
            ->text);
    }

    /** @return array<int, string> Models installed in Ollama, empty if it is not reachable. */
    public static function ollamaModels(string $url): array
    {
        try {
            return Http::timeout(2)->get(rtrim($url, '/').'/api/tags')->collect('models')->pluck('name')->all();
        } catch (Throwable) {
            return [];
        }
    }
}
