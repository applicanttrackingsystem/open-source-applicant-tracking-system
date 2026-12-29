<?php

namespace App\Support;

use App\Models\Account;
use App\Models\EmailIntegration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/** The account's own SMTP server, so sending mail needs no change to .env. */
class MailSettings
{
    public static function configured(?Account $account): bool
    {
        return filled($account?->setting('mail.host'));
    }

    public static function apply(?Account $account): void
    {
        if (! self::configured($account)) {
            return;
        }

        $mail = $account->setting('mail');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => $mail['host'],
            'mail.mailers.smtp.port' => (int) $mail['port'],
            // "smtps" encrypts from the first byte; "smtp" upgrades when the server offers it.
            'mail.mailers.smtp.scheme' => (int) $mail['port'] === 465 ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $mail['username'] ?: null,
            'mail.mailers.smtp.password' => filled($mail['password']) ? Crypt::decryptString($mail['password']) : null,
            'mail.from.address' => $mail['from_address'],
            'mail.from.name' => $mail['from_name'] ?: $account->name,
        ]);

        Mail::purge('smtp');
    }

    /** Someone's own mailbox, so a message really comes from them. @return array<string, mixed> */
    public static function mailbox(EmailIntegration $mailbox): array
    {
        return [
            'transport' => 'smtp', 'scheme' => 'smtps', 'port' => 465,
            'host' => $mailbox->credentials()['smtp_host'],
            'username' => $mailbox->email,
            'password' => $mailbox->credentials()['password'],
            'timeout' => 15,
        ];
    }

    /** True when a message would really leave the server. */
    public static function canSend(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
