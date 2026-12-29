<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EmailMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'to_emails' => 'array',
            'cc_emails' => 'array',
            'bcc_emails' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    /** Keeps a copy of mail that left through the shared mail server, so it shows on the candidate. */
    public static function log(Candidate $candidate, string $subject, string $body): void
    {
        self::query()->create([
            'account_id' => $candidate->account_id,
            'folder' => 'sent',
            'entity_type' => $candidate->getMorphClass(),
            'entity_id' => $candidate->id,
            'from_email' => config('mail.from.address'),
            'to_emails' => [$candidate->email],
            'subject' => mb_substr($subject, 0, 500),
            'body' => nl2br(e($body)),
            'sent_at' => now(),
        ]);
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(EmailIntegration::class, 'integration_id');
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }
}
