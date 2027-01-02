<?php

namespace App\Services\Mailbox;

use App\Models\Account;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\EmailMessage;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Takes a candidate email forwarded to a workspace's forwarding address and
 * files it: matched to the person it is from, or, when nobody matches, a new
 * candidate created from the sender. Runs outside any signed-in user, so the
 * account is always passed in and every write is scoped to it by hand.
 */
class InboundEmailIngest
{
    private const MAX_ATTACHMENTS = 5;

    private const FILE_TYPES = ['pdf', 'doc', 'docx'];

    /**
     * @param  array{from: ?string, from_name?: ?string, to?: array<int, string>, cc?: array<int, string>, subject?: ?string, body?: ?string, message_id?: ?string, attachments?: array<int, array{name: string, content: string}>}  $mail
     */
    public function ingest(Account $account, array $mail): ?EmailMessage
    {
        $from = filled($mail['from'] ?? null) ? Str::lower(trim((string) $mail['from'])) : null;

        if (! $from || ! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $externalId = filled($mail['message_id'] ?? null)
            ? (string) $mail['message_id']
            : 'fwd-'.hash('sha256', $account->id.'|'.$from.'|'.($mail['subject'] ?? '').'|'.Str::limit((string) ($mail['body'] ?? ''), 200, ''));

        if (EmailMessage::query()->where('account_id', $account->id)->whereNull('integration_id')->where('external_id', $externalId)->exists()) {
            return null;
        }

        $person = $this->match($account, $from) ?? $this->createCandidate($account, $from, $mail['from_name'] ?? null);

        $message = EmailMessage::query()->create([
            'account_id' => $account->id,
            'integration_id' => null,
            'folder' => 'inbox',
            'entity_type' => $person->getMorphClass(),
            'entity_id' => $person->id,
            'from_email' => $from,
            'to_emails' => array_values($mail['to'] ?? []),
            'cc_emails' => array_values($mail['cc'] ?? []),
            'subject' => Str::limit((string) ($mail['subject'] ?? ''), 255, ''),
            'body' => (string) str((string) ($mail['body'] ?? ''))->sanitizeHtml(),
            'external_id' => $externalId,
            'sent_at' => now(),
        ]);

        foreach (array_slice($mail['attachments'] ?? [], 0, self::MAX_ATTACHMENTS) as $file) {
            $this->keepFile($person, $file);
        }

        if ($person instanceof Candidate && $person->owner) {
            Notifier::send($person->owner, 'mail', 'Forwarded email from '.$person->full_name, (string) ($mail['subject'] ?? ''));
        }

        return $message;
    }

    private function match(Account $account, string $email): Candidate|Contact|null
    {
        return Candidate::query()->withoutGlobalScope('account')->where('account_id', $account->id)->where('email', $email)->first()
            ?? Contact::query()->withoutGlobalScopes(['account', Contact::CLIENT_SCOPE])->where('account_id', $account->id)->where('email', $email)->first();
    }

    private function createCandidate(Account $account, string $email, ?string $name): Candidate
    {
        $full = filled($name) ? Str::limit(trim($name), 255, '') : Str::before($email, '@');

        // No signed-in user here, so the candidate is owned by an account member.
        $ownerId = User::query()->where('account_id', $account->id)->orderBy('id')->value('id');

        return Candidate::query()->create([
            'account_id' => $account->id,
            'full_name' => $full !== '' ? $full : $email,
            'email' => $email,
            'source' => 'Forwarded email',
            'owner_id' => $ownerId,
            'created_by' => $ownerId,
        ]);
    }

    /** @param array{name: string, content: string} $file */
    private function keepFile(Candidate|Contact $person, array $file): void
    {
        $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));

        if (! in_array($extension, self::FILE_TYPES, true) || ($file['content'] ?? '') === '') {
            return;
        }

        $path = 'attachments/mail/'.Str::random(40).'.'.$extension;
        Storage::disk(Attachment::DISK)->put($path, $file['content']);

        $person->attachments()->create([
            'account_id' => $person->account_id,
            'kind' => 'attachment',
            'file_name' => mb_substr($file['name'], 0, 255),
            'storage_path' => $path,
            'uploaded_at' => now(),
        ]);
    }
}
