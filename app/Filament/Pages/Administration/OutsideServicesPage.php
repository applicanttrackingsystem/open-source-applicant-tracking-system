<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Services\LocalWhisper;
use App\Services\Transcriber;
use App\Support\OutsideServices;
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
use Filament\Schemas\Schema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class OutsideServicesPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Outside services';

    protected static ?string $slug = 'administration/services';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Outside services'];
    }

    public function mount(): void
    {
        $account = auth()->user()->account;
        // Saved keys are never sent back to the browser.
        $this->form->fill(collect(OutsideServices::FIELDS)->mapWithKeys(fn (string $field) => [$field => in_array($field, OutsideServices::SECRETS, true) ? null : OutsideServices::get($account, $field)])->all());
    }

    private function secret(string $field, string $label): TextInput
    {
        $saved = filled(auth()->user()->account->setting("services.{$field}"));

        return TextInput::make($field)->label($label)->password()->autocomplete('new-password')->maxLength(500)
            ->helperText($saved ? 'Saved. Leave blank to keep it.' : 'Stored encrypted.')
            ->hintAction(Action::make("forget_{$field}")->label('Remove')->color('danger')->requiresConfirmation()->visible($saved)
                ->action(function () use ($field): void {
                    OutsideServices::forget(auth()->user()->account, $field);
                    Notification::make()->title('Key removed')->success()->send();
                }));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Text messages (Twilio)')->icon('heroicon-o-chat-bubble-left-right')
                ->description('Sign up at twilio.com and buy a number. Twilio charges you for each message. Some countries, such as India, ask you to register your messages first.')
                ->columns(2)->schema([
                    TextInput::make('twilio_sid')->label('Account SID')->regex('/^AC[0-9a-fA-F]{32}$/')->placeholder('AC…')->autocomplete('off'),
                    $this->secret('twilio_token', 'Auth token'),
                    TextInput::make('twilio_from')->label('Your Twilio number')->regex('/^\+[1-9]\d{7,14}$/')->placeholder('+14155550100'),
                ])
                ->footerActions([Action::make('testTwilio')->label('Save and test')->color('gray')->action('testTwilio')]),
            Section::make('Find contact details (Hunter)')->icon('heroicon-o-magnifying-glass')
                ->description('Looks up work email addresses. Sign up at hunter.io for a key.')
                ->schema([$this->secret('hunter_key', 'API key')])
                ->footerActions([Action::make('testHunter')->label('Save and test')->color('gray')->action('testHunter')]),
            Section::make('Developer profiles (GitHub)')->icon('heroicon-o-code-bracket')
                ->description('Works without a key, about 5 searches an hour. A free token with no permissions raises that.')
                ->schema([$this->secret('github_token', 'Personal access token')])
                ->footerActions([Action::make('testGithub')->label('Save and test')->color('gray')->action('testGithub')]),
            Section::make('Voice answers to text')->icon('heroicon-o-microphone')
                ->description('Writes down recorded interview answers. Recordings are sent to the service you choose, and the candidate is told before they send. With Whisper on this computer or your own server they stay with you.')
                ->columns(2)->schema([
                    Select::make('transcribe_provider')->label('Service')->options(array_map(fn (array $provider) => $provider[0], Transcriber::PROVIDERS))->placeholder('Off')->native(false)->live()
                        ->helperText(fn (Get $get): ?string => match (true) {
                            $get('transcribe_provider') !== 'local' => null,
                            LocalWhisper::program() === null => 'Whisper was not found. Install it on this server (pip install openai-whisper) and, if needed, set WHISPER_PATH in .env.',
                            LocalWhisper::models() === [] => 'Whisper is installed but has no model yet. Run it once on this server to fetch one.',
                            default => 'Found on this computer. No key is needed and recordings never leave it.',
                        }),
                    Select::make('transcribe_whisper')->label('Model')->options(fn (): array => LocalWhisper::models())->native(false)
                        ->placeholder(fn (): string => (string) (array_key_first(LocalWhisper::models()) ?? 'None found'))
                        ->visible(fn (Get $get): bool => $get('transcribe_provider') === 'local')->helperText('Bigger models hear better and are slower. Blank uses the biggest one here.'),
                    $this->secret('transcribe_key', 'API key')->visible(fn (Get $get): bool => in_array($get('transcribe_provider'), ['openai', 'groq', 'own'], true)),
                    TextInput::make('transcribe_url')->label('Address of your server')->url()->maxLength(255)->placeholder('http://localhost:9000/v1')
                        ->visible(fn (Get $get): bool => $get('transcribe_provider') === 'own')->required(fn (Get $get): bool => $get('transcribe_provider') === 'own')
                        ->helperText('Any Whisper server that answers at /audio/transcriptions. The key may stay empty.'),
                    TextInput::make('transcribe_model')->label('Model')->maxLength(100)->visible(fn (Get $get): bool => in_array($get('transcribe_provider'), ['openai', 'groq', 'own'], true))
                        ->placeholder(fn (Get $get): ?string => Transcriber::PROVIDERS[$get('transcribe_provider')][2] ?? null)->helperText('Leave blank for the usual one.'),
                ])
                ->footerActions([Action::make('testTranscribe')->label('Save and test')->color('gray')->action('testTranscribe')]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        OutsideServices::save(auth()->user()->account, $this->form->getState());

        foreach (OutsideServices::SECRETS as $field) {
            $this->data[$field] = null;
        }

        Notification::make()->title('Outside services saved')->success()->send();
    }

    public function testTwilio(): void
    {
        $this->check('Twilio', ['twilio_sid', 'twilio_token'], fn (string $sid, string $token) => Http::withBasicAuth($sid, $token)->timeout(10)->get('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'.json'));
    }

    public function testHunter(): void
    {
        $this->check('Hunter', ['hunter_key'], fn (string $key) => Http::withHeaders(['X-API-KEY' => $key])->timeout(10)->get('https://api.hunter.io/v2/account'));
    }

    public function testGithub(): void
    {
        $this->check('GitHub', ['github_token'], fn (string $token) => Http::withToken($token)->withUserAgent('open-ats')->timeout(10)->get('https://api.github.com/rate_limit'));
    }

    /** Sends one second of silence, so key, address and model are all really tried. */
    public function testTranscribe(): void
    {
        $this->save();
        $silence = 'RIFF'.pack('V', 32036).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16).'data'.pack('V', 32000).str_repeat("\0", 32000);

        try {
            app(Transcriber::class)->text(auth()->user()->account->refresh(), $silence, 'test.wav');
            Notification::make()->title('Transcription works')->success()->send();
        } catch (ConnectionException) {
            Notification::make()->title('The transcription service could not be reached')->danger()->send();
        } catch (Throwable $exception) {
            Notification::make()->title('Transcription does not work yet')->body($exception->getMessage())->danger()->send();
        }
    }

    /** @param array<int, string> $fields */
    private function check(string $name, array $fields, callable $call): void
    {
        $this->save();
        $account = auth()->user()->account->refresh();
        $keys = array_filter(array_map(fn (string $field) => OutsideServices::get($account, $field), $fields));

        if (count($keys) !== count($fields)) {
            Notification::make()->title("Fill in the {$name} fields first")->warning()->send();

            return;
        }

        try {
            $answer = $call(...$keys);
            $answer->successful()
                ? Notification::make()->title("{$name} works")->success()->send()
                : Notification::make()->title("{$name} refused the key")->body('It answered '.$answer->status().'.')->danger()->send();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title("{$name} could not be reached")->danger()->send();
        }
    }
}
