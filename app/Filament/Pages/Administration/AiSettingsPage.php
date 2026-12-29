<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Support\AiSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class AiSettingsPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'AI settings';

    protected static ?string $slug = 'administration/ai';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $saved = auth()->user()->account->setting('ai', []);

        // The stored key is never sent back to the browser.
        $this->form->fill([
            'provider' => $saved['provider'] ?? null,
            'model' => $saved['model'] ?? null,
            'url' => $saved['url'] ?? null,
            'key' => null,
        ]);
    }

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'AI settings'];
    }

    public function form(Schema $schema): Schema
    {
        $needsUrl = fn (Get $get): bool => in_array($get('provider'), AiSettings::NEEDS_URL);

        return $schema->statePath('data')->components([
            Section::make('AI provider')
                ->description('Copilot uses this for every user in your workspace.')
                ->columns(2)
                ->schema([
                    Select::make('provider')
                        ->options(AiSettings::PROVIDERS)
                        ->placeholder('No AI (database answers only)')
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            $set('model', null);
                            $set('key', null);
                            $set('url', $state === 'ollama' ? 'http://localhost:11434' : null);
                        }),
                    TextInput::make('model')
                        ->maxLength(100)
                        ->datalist(fn (Get $get): array => $get('provider') === 'ollama' ? AiSettings::ollamaModels((string) ($get('url') ?: 'http://localhost:11434')) : [])
                        ->required(fn (Get $get): bool => in_array($get('provider'), ['ollama', 'openai-compatible']))
                        ->helperText(fn (Get $get): string => $get('provider') === 'ollama' ? 'Pick one of your installed models.' : 'Model ID from your provider. Leave blank for its default.')
                        ->visible(fn (Get $get): bool => filled($get('provider'))),
                    TextInput::make('url')
                        ->label('Server URL')
                        ->url()
                        ->required($needsUrl)
                        ->visible($needsUrl),
                    TextInput::make('key')
                        ->label('API key')
                        ->password()
                        ->autocomplete('new-password')
                        ->maxLength(500)
                        ->helperText(fn (): string => filled(auth()->user()->account->setting('ai.key')) ? 'A key is saved. Leave blank to keep it.' : 'Stored encrypted. Not needed for Ollama.')
                        ->visible(fn (Get $get): bool => filled($get('provider'))),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save')->submit('save'),
                        Action::make('test')->label('Test connection')->color('gray')->action('test'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        AiSettings::save(auth()->user()->account, $this->config());

        $this->data['key'] = null;

        Notification::make()->title('AI settings saved')->success()->send();
    }

    public function test(): void
    {
        $config = $this->config();

        if (blank($config['provider'])) {
            Notification::make()->title('Choose a provider first')->warning()->send();

            return;
        }

        try {
            $reply = AiSettings::ask($config, 'You are a connection test.', [], 'Reply with the single word OK.');
            Notification::make()->title('Connected')->body('The model replied: '.str($reply)->limit(100))->success()->send();
        } catch (Throwable $e) {
            report($e);
            $message = filled($config['key']) ? str_replace($config['key'], '[key]', $e->getMessage()) : $e->getMessage();
            Notification::make()->title('Connection failed')->body(str($message)->limit(300))->danger()->persistent()->send();
        }
    }

    /**
     * The form values, with the saved key filled in when it may be reused.
     *
     * @return array{provider: ?string, model: ?string, url: ?string, key: ?string}
     */
    private function config(): array
    {
        $data = $this->form->getState();
        $config = [
            'provider' => $data['provider'] ?? null,
            'model' => $data['model'] ?? null,
            'url' => $data['url'] ?? null,
            'key' => $data['key'] ?? null,
        ];

        if (blank($config['provider'])) {
            return $config;
        }

        if (blank($config['key'])) {
            $account = auth()->user()->account;
            $saved = $account->setting('ai');

            // A saved key only goes to the provider and address it was saved for.
            if (($saved['provider'] ?? null) === $config['provider'] && ($saved['url'] ?? null) === $config['url']) {
                $config['key'] = AiSettings::resolve($account)['key'] ?? null;
            }
        }

        if (blank($config['key']) && ! in_array($config['provider'], AiSettings::KEY_OPTIONAL)) {
            throw ValidationException::withMessages(['data.key' => 'Enter the API key for this provider.']);
        }

        return $config;
    }
}
