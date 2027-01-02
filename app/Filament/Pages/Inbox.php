<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Settings\Integrations;
use App\Filament\Resources\Administration\EmailTemplates\EmailTemplatesResource;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Models\EmailTemplate;
use App\Models\Job;
use App\Support\InboxForwarding;
use App\Support\MailSettings;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * The signed-in person's mail. Only messages of their own connected mailboxes are shown.
 */
class Inbox extends Page
{
    private const FOLDERS = ['inbox', 'sent', 'drafts'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Inbox';

    protected static ?string $slug = 'inbox';

    protected string $view = 'filament.pages.inbox';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('inbox.view');
    }

    public string $folder = 'inbox';

    public ?int $selectedMessageId = null;

    protected function getHeaderActions(): array
    {
        return [
            $this->composeAction(),
            Action::make('templates')->label('Manage templates')->icon('heroicon-o-document-text')->color('gray')->outlined()
                ->visible(fn (): bool => EmailTemplatesResource::canAccess())
                ->url(fn (): string => EmailTemplatesResource::getUrl()),
            Action::make('integrations')->label('My mailboxes')->icon('heroicon-o-cog-6-tooth')->color('gray')->outlined()
                ->url(fn (): string => Integrations::getUrl()),
            Action::make('forwarding')->label('Forwarding address')->icon('heroicon-o-arrow-right-circle')->color('gray')->outlined()
                ->modalHeading('Candidate forwarding address')
                ->modalSubmitAction(false)->modalCancelActionLabel('Close')
                ->modalContent(function (): HtmlString {
                    if (! InboxForwarding::enabled()) {
                        return new HtmlString('<p class="text-sm text-gray-500">Forwarding is not set up yet. An administrator sets <code>MAIL_INBOUND_DOMAIN</code> and <code>MAIL_INBOUND_SECRET</code>, then points an inbound-email provider at <code>/api/inbound/email</code>.</p>');
                    }

                    $address = e((string) InboxForwarding::address(Auth::user()->account));

                    return new HtmlString('<p class="text-sm text-gray-500">Forward candidate emails to this address. Each lands in your Inbox, matched to the candidate it is from — or a new candidate is created from the sender.</p><p class="mt-3 select-all rounded-lg bg-gray-100 px-3 py-2 font-mono text-sm dark:bg-white/10">'.$address.'</p>');
                }),
            Action::make('checkMail')->label('Check mail')->icon('heroicon-o-arrow-path')->color('gray')->outlined()
                ->visible(fn (): bool => $this->integrations()->contains(fn (EmailIntegration $mailbox) => $mailbox->isConnected()))
                ->action(fn () => Integrations::check($this->integrations())),
        ];
    }

    public function integrations(): Collection
    {
        return EmailIntegration::query()->where('user_id', Auth::id())->get();
    }

    /** @return Builder<EmailMessage> */
    private function mine(): Builder
    {
        return EmailMessage::query()
            ->where('account_id', Auth::user()->account_id)
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('integration_id', EmailIntegration::query()->where('user_id', Auth::id())->select('id'))
                // Forwarded mail belongs to no single mailbox; the whole workspace sees it.
                ->orWhereNull('integration_id'));
    }

    public function messages(): Collection
    {
        return $this->mine()->where('folder', $this->folder)->latest('sent_at')->latest('id')->limit(100)->get();
    }

    public function selectedMessage(): ?EmailMessage
    {
        return $this->selectedMessageId ? $this->mine()->find($this->selectedMessageId) : null;
    }

    public function selectFolder(string $folder): void
    {
        $this->folder = in_array($folder, self::FOLDERS, true) ? $folder : 'inbox';
        $this->selectedMessageId = null;
    }

    public function selectMessage(int $id): void
    {
        $this->selectedMessageId = $this->mine()->whereKey($id)->value('id');
    }

    public function composeAction(): Action
    {
        return Action::make('compose')
            ->label('Compose')
            ->icon('heroicon-o-pencil-square')
            ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('inbox.send'))
            ->modalHeading('New email')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Send')
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->makeModalSubmitAction('saveDraft', arguments: ['draft' => true])->label('Save draft')->color('gray'),
            ])
            ->mountUsing(function (Action $action, $schema, array $arguments): void {
                if ($this->integrations()->isEmpty()) {
                    Notification::make()->title('No email provider integrated yet')->body('Connect one under Settings > Integrations.')->warning()->send();
                    $action->cancel();
                }

                $draft = isset($arguments['message']) ? $this->mine()->where('folder', 'drafts')->find($arguments['message']) : null;

                if ($original = isset($arguments['reply']) ? $this->mine()->where('folder', 'inbox')->find($arguments['reply']) : null) {
                    $schema->fill([
                        'integration_id' => $original->integration_id, 'to' => [$original->from_email], 'cc' => [], 'bcc' => [],
                        'subject' => str($original->subject)->startsWith('Re:') ? $original->subject : 'Re: '.$original->subject,
                    ]);

                    return;
                }

                $schema->fill([
                    'integration_id' => $draft?->integration_id ?? $this->integrations()->first()->id,
                    'to' => $draft?->to_emails ?? [],
                    'cc' => $draft?->cc_emails ?? [],
                    'bcc' => $draft?->bcc_emails ?? [],
                    'job_id' => $draft?->entity_type === 'job' ? $draft->entity_id : null,
                    'subject' => $draft?->subject,
                    'body' => $draft?->body,
                ]);
            })
            ->schema(fn (): array => [
                Select::make('integration_id')->label('From')->required()
                    ->options(fn () => $this->integrations()->pluck('email', 'id')),
                $this->addressField('to', 'To'),
                $this->addressField('cc', 'Cc'),
                $this->addressField('bcc', 'Bcc'),
                Select::make('job_id')->label('Job')->searchable()
                    ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id')),
                Select::make('template_id')->label('Template')
                    ->options(fn () => $this->templates()->pluck('name', 'id'))
                    ->live()
                    ->afterStateUpdated(function ($state, $set): void {
                        if ($template = $this->templates()->find($state)) {
                            $set('subject', $template->subject);
                            $set('body', $this->asHtml((string) $template->body));
                        }
                    }),
                TextInput::make('subject')->maxLength(255),
                RichEditor::make('body')->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                    ->helperText('Merge tags: {{candidate.full_name}}, {{job.position_name}}, {{'.(Terminology::isAgency() ? 'client' : 'department').'.name}}, {{user.name}}'),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                $this->deliver($data, (bool) ($arguments['draft'] ?? false), $arguments['message'] ?? null, $action);
            });
    }

    public function deleteMessageAction(): Action
    {
        return Action::make('deleteMessage')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $this->mine()->whereKey($arguments['message'] ?? 0)->delete();
                $this->selectedMessageId = null;
            });
    }

    /** Email bodies are written by people, so they are cleaned before they are shown. */
    public function safeBody(EmailMessage $message): string
    {
        return str($this->asHtml((string) $message->body))->sanitizeHtml()->toString();
    }

    private function addressField(string $name, string $label): TagsInput
    {
        return TagsInput::make($name)->label($label)
            ->splitKeys(['Tab', ',', ' '])
            ->suggestions(fn (): array => Candidate::query()->whereNotNull('email')->limit(300)->pluck('email')
                ->concat(Contact::query()->whereNotNull('email')->limit(300)->pluck('email'))->unique()->values()->all())
            ->nestedRecursiveRules(['email']);
    }

    private function templates()
    {
        return EmailTemplate::query()
            ->where('account_id', Auth::user()->account_id)
            ->where(fn ($query) => $query->where('is_shared', true)->orWhere('created_by', Auth::id()))
            ->orderBy('name')->get();
    }

    private function asHtml(string $body): string
    {
        return $body === strip_tags($body) ? nl2br(e($body)) : $body;
    }

    private function deliver(array $data, bool $draft, ?int $draftId, Action $action): void
    {
        $integration = $this->integrations()->firstWhere('id', (int) $data['integration_id']);
        abort_unless($integration !== null, 403);

        if (! $draft) {
            $check = Validator::make($data, ['to' => ['required', 'array'], 'subject' => ['required'], 'body' => ['required']], [
                'to.required' => 'Add at least one recipient.',
                'subject.required' => 'Add a subject.',
                'body.required' => 'Write a message.',
            ]);

            if ($check->fails()) {
                Notification::make()->title($check->errors()->first())->danger()->send();
                $action->halt();
            }
        }

        $job = filled($data['job_id'] ?? null) ? Job::query()->find($data['job_id']) : null;
        $candidate = Candidate::query()->where('email', $data['to'][0] ?? '')->first();
        $preferences = Auth::user()->preferences['email'] ?? [];
        $body = $draft ? (string) ($data['body'] ?? '') : $this->merge((string) $data['body'], $candidate, $job).(filled($preferences['signature'] ?? null) ? '<br>'.$preferences['signature'] : '');

        $sent = ! $draft && $this->send($integration, $data, $body, $preferences);

        $message = ($draftId ? $this->mine()->where('folder', 'drafts')->find($draftId) : null) ?? new EmailMessage;
        $message->fill([
            'account_id' => Auth::user()->account_id,
            'integration_id' => $integration->id,
            'folder' => $sent ? 'sent' : 'drafts',
            'entity_type' => $candidate ? 'candidate' : ($job ? 'job' : null),
            'entity_id' => $candidate?->id ?? $job?->id,
            'from_email' => $integration->email,
            'to_emails' => array_values($data['to'] ?? []),
            'cc_emails' => array_values($data['cc'] ?? []),
            'bcc_emails' => array_values($data['bcc'] ?? []),
            'subject' => $data['subject'] ?? null,
            // A draft that could not be sent keeps its merge tags for the next try.
            'body' => $sent ? $body : ($data['body'] ?? null),
            'sent_at' => $sent ? now() : null,
        ])->save();

        if ($draft) {
            Notification::make()->title('Draft saved')->success()->send();
        } elseif ($sent) {
            Notification::make()->title('Email sent')->success()->send();
        }

        $this->selectFolder($message->folder);
    }

    private function send(EmailIntegration $integration, array $data, string $body, array $preferences): bool
    {
        $own = $integration->isConnected() && filled($integration->credentials()['smtp_host'] ?? null);
        MailSettings::apply(Auth::user()->account);

        // Without a server the message would only be written to a log.
        if (! $own && ! MailSettings::canSend()) {
            Notification::make()->title('Not sent: no mail server is set up')->body('The message is kept in Drafts.')->warning()->send();

            return false;
        }

        try {
            $mailer = $own ? Mail::build(MailSettings::mailbox($integration)) : Mail::mailer();
            $mailer->html(str($body)->sanitizeHtml()->toString(), function ($mail) use ($integration, $data, $preferences, $own): void {
                $mail->to($data['to'])
                    ->subject($data['subject'])
                    ->from($own ? $integration->email : config('mail.from.address'), ($preferences['sender_name'] ?? null) ?: Auth::user()->displayName())
                    ->replyTo($integration->email);

                if (filled($data['cc'] ?? null)) {
                    $mail->cc($data['cc']);
                }

                $bcc = array_values($data['bcc'] ?? []);

                if ($preferences['copy_me'] ?? false) {
                    $bcc[] = $integration->email;
                }

                if ($bcc !== []) {
                    $mail->bcc($bcc);
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('Not sent: the mail server refused it')->body('The message is kept in Drafts.')->danger()->send();

            return false;
        }

        return true;
    }

    private function merge(string $body, ?Candidate $candidate, ?Job $job): string
    {
        $tags = [
            '{{candidate.full_name}}' => $candidate?->full_name,
            '{{user.name}}' => Auth::user()->displayName(),
            '{{user.email}}' => Auth::user()->email,
            '{{job.position_name}}' => $job?->position_name,
            '{{job.reference}}' => $job?->reference,
            '{{job.location}}' => $job?->location,
            '{{client.name}}' => $job?->organization?->name,
            '{{department.name}}' => $job?->organization?->name,
        ];

        return str_replace(array_keys($tags), array_map(fn ($value) => e((string) $value), array_values($tags)), $body);
    }
}
