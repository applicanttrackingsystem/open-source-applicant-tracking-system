<?php

namespace App\Services\Mailbox;

use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Services\Notifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Brings in mail from people who are already on file. Everything else in the
 * mailbox is private to its owner, so it is neither opened nor stored.
 */
class MailboxSync
{
    private const PER_RUN = 500;

    private const MAX_BYTES = 15 * 1024 * 1024;

    private const FILE_TYPES = ['pdf', 'doc', 'docx'];

    /** @return int how many messages came in */
    public function run(EmailIntegration $mailbox): int
    {
        if (! $mailbox->isConnected()) {
            return 0;
        }

        // The timer and the "Check mail" button may meet.
        return (int) Cache::lock("mailbox-{$mailbox->id}", 300)->get(function () use ($mailbox): int {
            $client = null;

            try {
                $client = $this->open($mailbox->credentials()['imap_host']);
                $client->login($mailbox->email, $mailbox->credentials()['password']);
                $count = $this->read($client, $mailbox);
                $mailbox->update(['last_checked_at' => now(), 'last_error' => null]);

                return $count;
            } catch (Throwable $exception) {
                report($exception);
                $mailbox->update(['last_checked_at' => now(), 'last_error' => Str::limit($exception->getMessage(), 480)]);

                return 0;
            } finally {
                $client?->close();
            }
        });
    }

    public function open(string $host): ImapClient
    {
        return ImapClient::connect($host);
    }

    private function read(ImapClient $client, EmailIntegration $mailbox): int
    {
        $validity = $client->openInbox();
        $last = (int) $mailbox->uid_validity === $validity ? (int) $mailbox->last_uid : 0;

        // The first time, look back a month. After that, only at what is new.
        $uids = $client->search($last > 0 ? 'UID '.($last + 1).':*' : 'SINCE '.now()->subDays(30)->format('d-M-Y'));
        $uids = array_slice(array_filter($uids, fn (int $uid): bool => $uid > $last), 0, self::PER_RUN);
        $count = 0;

        foreach (array_chunk($uids, 100) as $chunk) {
            $senders = $client->senders($chunk);

            foreach ($chunk as $uid) {
                $from = MimeMessage::emails(MimeMessage::split($senders[$uid]['header'] ?? '')[0]['from'] ?? '')[0] ?? null;
                $person = $from ? $this->person($mailbox, $from) : null;

                if ($person && $senders[$uid]['size'] <= self::MAX_BYTES) {
                    $count += $this->store($mailbox, $person, $from, $uid, new MimeMessage($client->message($uid))) ? 1 : 0;
                }

                $mailbox->update(['last_uid' => $uid, 'uid_validity' => $validity]);
            }
        }

        return $count;
    }

    private function person(EmailIntegration $mailbox, string $email): Candidate|Contact|null
    {
        $account = $mailbox->user->account_id;

        return Candidate::query()->withoutGlobalScope('account')->where('account_id', $account)->where('email', $email)->first()
            ?? Contact::query()->withoutGlobalScopes(['account', Contact::CLIENT_SCOPE])->where('account_id', $account)->where('email', $email)->first();
    }

    private function store(EmailIntegration $mailbox, Candidate|Contact $person, string $from, int $uid, MimeMessage $mail): bool
    {
        $id = $mail->id() ?: "uid-{$mailbox->uid_validity}-{$uid}";

        if (EmailMessage::query()->where('integration_id', $mailbox->id)->where('external_id', $id)->exists()) {
            return false;
        }

        EmailMessage::query()->create([
            'account_id' => $person->account_id,
            'integration_id' => $mailbox->id,
            'folder' => 'inbox',
            'entity_type' => $person->getMorphClass(),
            'entity_id' => $person->id,
            'from_email' => $from,
            'to_emails' => $mail->addresses('to'),
            'cc_emails' => $mail->addresses('cc'),
            'subject' => $mail->subject(),
            'body' => str($mail->body())->sanitizeHtml(),
            'external_id' => $id,
            'sent_at' => $mail->date(),
        ]);

        foreach (array_slice($mail->files, 0, 5) as $file) {
            $this->keepFile($mailbox, $person, $file);
        }

        Notifier::send($mailbox->user, 'mail', 'New email from '.$person->full_name, $mail->subject());

        return true;
    }

    /** @param array{name: string, content: string} $file */
    private function keepFile(EmailIntegration $mailbox, Candidate|Contact $person, array $file): void
    {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (! in_array($extension, self::FILE_TYPES, true) || $file['content'] === '') {
            return;
        }

        $path = 'attachments/mail/'.Str::random(40).'.'.$extension;
        Storage::disk(Attachment::DISK)->put($path, $file['content']);
        $person->attachments()->create([
            'account_id' => $person->account_id,
            'kind' => 'attachment',
            'file_name' => mb_substr($file['name'], 0, 255),
            'storage_path' => $path,
            'uploaded_by' => $mailbox->user_id,
            'uploaded_at' => now(),
        ]);
    }
}
