<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\Settings;
use App\Filament\Resources\Activities\CalendarSync;
use App\Models\EmailIntegration;
use App\Services\Mailbox\MailboxSync;
use App\Services\WebhookSender;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use RuntimeException;
use Throwable;

class Integrations extends Page implements HasTable
{
    use InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Integrations';

    protected static ?string $slug = 'settings/integrations';

    public function getBreadcrumbs(): array
    {
        return [Settings::getUrl() => 'Settings', 'Integrations'];
    }

    /** Named after the action, so Filament can find it again when it is clicked. */
    public function calendarSyncAction(): Action
    {
        return CalendarSync::action();
    }

    public function content(Schema $schema): Schema
    {
        $sends = MailSettings::canSend() || MailSettings::configured(auth()->user()->account);

        return $schema->components([
            Section::make('Your mailbox')->icon('heroicon-o-envelope')
                ->description('Send as yourself and see replies in the Inbox. Only mail from candidates and contacts who are on file is brought in, and it shows on their profile for your team. Everything else in your mailbox stays unread and is not stored.')
                ->schema([EmbeddedTable::make()]),
            Section::make('Calendar')->icon('heroicon-o-calendar-days')
                ->description('See your activities in Google, Outlook or Apple Calendar.')
                ->schema([Actions::make([$this->calendarSyncAction()])]),
            Section::make('Shared mail server')->icon('heroicon-o-server')
                ->description('Set by your administrator. Used for invitations, mass email and automations.')
                ->schema([TextEntry::make('mail')->label('Sending')->state($sends ? 'Ready' : 'Not set up. Ask your administrator.')->badge()->color($sends ? 'success' : 'warning')]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => EmailIntegration::query()->where('user_id', auth()->id()))
            ->columns([
                TextColumn::make('email')->weight('bold'),
                TextColumn::make('status')->badge()->state(fn (EmailIntegration $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => EmailIntegration::STATUS_COLORS[$state] ?? 'gray')
                    ->description(fn (EmailIntegration $record): ?string => $record->last_error)->wrap(),
                TextColumn::make('last_checked_at')->label('Last checked')->since()->placeholder('Never'),
            ])
            ->headerActions([$this->connectAction()])
            ->recordActions([
                Action::make('check')->label('Check now')->icon('heroicon-o-arrow-path')->visible(fn (EmailIntegration $record): bool => $record->isConnected())
                    ->action(fn (EmailIntegration $record) => self::check([$record])),
                DeleteAction::make()->label('Disconnect')->modalHeading('Disconnect mailbox')
                    ->modalDescription('Its messages are removed from Open ATS too. Your real mailbox is not touched.'),
            ])
            ->emptyStateHeading('No mailbox connected')
            ->emptyStateIcon('heroicon-o-envelope')
            ->paginated(false);
    }

    private function connectAction(): Action
    {
        $custom = fn (Get $get): bool => $get('provider') === 'other';

        return Action::make('connectMailbox')->label('Connect mailbox')->icon('heroicon-o-plus')->modalWidth('lg')
            ->schema([
                Select::make('provider')->label('Mail provider')->options(array_map(fn (array $provider) => $provider[0], EmailIntegration::PROVIDERS))->default('gmail')->required()->native(false)->live()
                    ->helperText(fn (Get $get): ?string => EmailIntegration::PROVIDERS[$get('provider')][3] ?? null),
                TextInput::make('email')->label('Email address')->email()->required()->maxLength(254),
                TextInput::make('password')->label('App password')->password()->autocomplete('new-password')->required()->maxLength(500)->helperText('Stored encrypted. Used only to read and send your mail.'),
                TextInput::make('imap_host')->label('Incoming server (IMAP)')->placeholder('imap.example.com')->maxLength(255)->visible($custom)->required($custom)->helperText('Port 993 is used.'),
                TextInput::make('smtp_host')->label('Outgoing server (SMTP)')->placeholder('smtp.example.com')->maxLength(255)->visible($custom)->required($custom)->helperText('Port 465 is used.'),
            ])
            ->modalSubmitActionLabel('Connect')
            ->action(fn (array $data, Action $action) => $this->connect($data, $action));
    }

    private function connect(array $data, Action $action): void
    {
        [, $imap, $smtp] = EmailIntegration::PROVIDERS[$data['provider']];
        $hosts = ['imap_host' => trim($data['imap_host'] ?? $imap), 'smtp_host' => trim($data['smtp_host'] ?? $smtp)];
        // Google shows its app passwords in groups of four, which people copy with the spaces.
        $password = $data['provider'] === 'gmail' ? str_replace(' ', '', $data['password']) : $data['password'];

        try {
            foreach ($hosts as $host) {
                if (parse_url('https://'.$host, PHP_URL_HOST) !== $host || WebhookSender::publicAddress('https://'.$host) === null) {
                    throw new RuntimeException("The mail server {$host} cannot be used.");
                }
            }

            $client = app(MailboxSync::class)->open($hosts['imap_host']);
            $client->login($data['email'], $password);
            $client->close();
        } catch (Throwable $exception) {
            Notification::make()->title('Not connected')->body(str($exception->getMessage())->limit(200))->danger()->send();
            $action->halt();
        }

        $mailbox = EmailIntegration::query()->updateOrCreate(['user_id' => auth()->id(), 'email' => mb_strtolower($data['email'])], [
            'provider' => $data['provider'],
            'credentials_encrypted' => $hosts + ['password' => $password],
            'connected_at' => now(),
            'last_error' => null,
        ]);

        self::check([$mailbox]);
    }

    /** @param iterable<EmailIntegration> $mailboxes */
    public static function check(iterable $mailboxes): void
    {
        $count = 0;
        $problem = null;

        foreach ($mailboxes as $mailbox) {
            $count += app(MailboxSync::class)->run($mailbox);
            $problem ??= $mailbox->last_error;
        }

        $problem
            ? Notification::make()->title('Mail could not be read')->body($problem)->danger()->send()
            : Notification::make()->title($count === 0 ? 'No new mail from people on file' : "{$count} new messages")->success()->send();
    }
}
