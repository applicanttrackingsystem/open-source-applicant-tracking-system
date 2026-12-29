<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailSettingsPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Mail server';

    protected static ?string $slug = 'administration/mail';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Mail server'];
    }

    public function mount(): void
    {
        // The stored password is never sent back to the browser.
        $this->form->fill(['password' => null, 'port' => 587] + (auth()->user()->account->setting('mail') ?? []));
        $this->data['password'] = null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Outgoing mail (SMTP)')
                ->description('Used for invitations and for mail sent from the Inbox. Your email provider lists these values.')
                ->columns(2)
                ->schema([
                    TextInput::make('host')->label('Server')->placeholder('smtp.example.com')->maxLength(255)->helperText('Leave blank to send no mail.'),
                    TextInput::make('port')->numeric()->minValue(1)->maxValue(65535)->default(587)->requiredWith('host'),
                    TextInput::make('username')->maxLength(255)->autocomplete('off'),
                    TextInput::make('password')->password()->autocomplete('new-password')->maxLength(500)
                        ->helperText(fn (): string => filled(auth()->user()->account->setting('mail.password')) ? 'A password is saved. Leave blank to keep it.' : 'Stored encrypted.'),
                    TextInput::make('from_address')->label('From address')->email()->maxLength(255)->requiredWith('host'),
                    TextInput::make('from_name')->label('From name')->maxLength(255),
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
                        Action::make('test')->label('Save and send me a test')->color('gray')->action('test'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $account = auth()->user()->account;
        $saved = $account->setting('mail') ?? [];
        $settings = $account->settings ?? [];

        if (blank($data['host'] ?? null)) {
            unset($settings['mail']);
        } else {
            // A saved password only ever goes to the server it was saved for.
            $sameServer = ($saved['host'] ?? null) === $data['host'] && ($saved['username'] ?? null) === ($data['username'] ?? null);

            $settings['mail'] = [
                'host' => $data['host'],
                'port' => (int) $data['port'],
                'username' => $data['username'] ?? null,
                'password' => filled($data['password'] ?? null) ? Crypt::encryptString($data['password']) : ($sameServer ? ($saved['password'] ?? null) : null),
                'from_address' => $data['from_address'],
                'from_name' => $data['from_name'] ?? null,
            ];
        }

        $account->update(['settings' => $settings ?: null]);
        $this->data['password'] = null;

        Notification::make()->title('Mail settings saved')->success()->send();
    }

    public function test(): void
    {
        $this->save();
        MailSettings::apply(auth()->user()->account->refresh());

        if (! MailSettings::canSend()) {
            Notification::make()->title('Enter a mail server first')->warning()->send();

            return;
        }

        try {
            Mail::raw('Your Open ATS mail settings work.', fn ($mail) => $mail->to(auth()->user()->email)->subject('Open ATS test'));
            Notification::make()->title('Test mail sent to '.auth()->user()->email)->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('The mail server refused it')->body(str($e->getMessage())->limit(300))->danger()->persistent()->send();
        }
    }
}
