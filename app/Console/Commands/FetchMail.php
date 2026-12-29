<?php

namespace App\Console\Commands;

use App\Models\EmailIntegration;
use App\Services\Mailbox\MailboxSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('mail:fetch')]
#[Description('Bring in new mail from candidates and contacts for every connected mailbox')]
class FetchMail extends Command
{
    public function handle(MailboxSync $sync): int
    {
        EmailIntegration::query()->whereHas('user', fn ($query) => $query->where('is_active', true))->with('user')
            ->each(fn (EmailIntegration $mailbox) => $sync->run($mailbox));

        return self::SUCCESS;
    }
}
