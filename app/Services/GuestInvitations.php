<?php

namespace App\Services;

use App\Enums\GuestStatus;
use App\Models\Contact;
use App\Support\MailSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Guests have no password. They get a signed link to their own page, which
 * stops working after 30 days, or at once when access is disabled or removed.
 */
class GuestInvitations
{
    public const DAYS = 30;

    public function link(Contact $contact): string
    {
        return URL::temporarySignedRoute('guest.portal', now()->addDays(self::DAYS), ['contact' => $contact->id]);
    }

    /** @return bool whether the mail really left */
    public function send(Contact $contact): bool
    {
        $contact->guestAccess()->update(['invited_at' => now()]);

        if ($contact->guest_status === GuestStatus::NotConverted) {
            $contact->update(['guest_status' => GuestStatus::Invited]);
        }

        MailSettings::apply($contact->account);

        if (! MailSettings::canSend() && ! app()->runningUnitTests()) {
            return false;
        }

        try {
            Mail::raw(
                "Hello {$contact->full_name},\n\n{$contact->account->name} invited you to follow their hiring for you. Open your page here (the link works for ".self::DAYS." days, please do not forward it):\n\n".$this->link($contact),
                fn ($mail) => $mail->to($contact->email)->subject('Your guest access to '.$contact->account->name),
            );
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
