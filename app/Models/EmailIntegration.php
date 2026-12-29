<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone's own mailbox. */
class EmailIntegration extends Model
{
    /** provider => [label, IMAP server, SMTP server, help] */
    public const PROVIDERS = [
        'gmail' => ['Gmail', 'imap.gmail.com', 'smtp.gmail.com', 'Google needs an app password: Google Account > Security > 2-Step Verification > App passwords.'],
        'yahoo' => ['Yahoo', 'imap.mail.yahoo.com', 'smtp.mail.yahoo.com', 'Yahoo needs an app password: Account security > Generate app password.'],
        'icloud' => ['iCloud', 'imap.mail.me.com', 'smtp.mail.me.com', 'Apple needs an app-specific password from account.apple.com.'],
        'zoho' => ['Zoho', 'imap.zoho.com', 'smtp.zoho.com', 'Switch on IMAP access in Zoho Mail settings first.'],
        'other' => ['Other', '', '', 'Your provider lists these addresses. Outlook and Microsoft 365 do not accept passwords here.'],
    ];

    protected $guarded = ['id'];

    protected $hidden = ['credentials_encrypted'];

    protected function casts(): array
    {
        return ['connected_at' => 'datetime', 'last_checked_at' => 'datetime', 'credentials_encrypted' => 'encrypted:array'];
    }

    /** @return array{imap_host?: string, smtp_host?: string, password?: string} */
    public function credentials(): array
    {
        try {
            return is_array($this->credentials_encrypted) ? $this->credentials_encrypted : [];
        } catch (DecryptException) {
            // Saved with another app key. It counts as not connected and must not stop other mailboxes.
            return [];
        }
    }

    /** The sample mailbox in the demo data has no password and connects to nothing. */
    public function isConnected(): bool
    {
        return filled($this->credentials()['password'] ?? null) && filled($this->credentials()['imap_host'] ?? null);
    }

    public const STATUS_COLORS = ['Working' => 'success', 'Problem' => 'danger'];

    public function statusLabel(): string
    {
        return match (true) {
            ! $this->isConnected() => 'Not connected',
            filled($this->last_error) => 'Problem',
            default => 'Working',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
