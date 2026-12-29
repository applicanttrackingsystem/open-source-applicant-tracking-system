<?php

namespace App\Services;

use App\Models\User;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Tells a user about something, in the ways they chose under Settings > Notifications. */
class Notifier
{
    public const DEFAULTS = [
        'app_assignments' => true, 'app_mentions' => true, 'app_stage_changes' => true, 'app_interviews' => true, 'app_mail' => true,
        'email_assignments' => true, 'email_mentions' => true, 'email_stage_changes' => false, 'email_interviews' => true, 'email_mail' => false,
    ];

    public static function wants(User $user, string $channel, string $event): bool
    {
        return (bool) ($user->preferences['notifications']["{$channel}_{$event}"] ?? self::DEFAULTS["{$channel}_{$event}"] ?? false);
    }

    public static function send(?User $user, string $event, string $title, string $body, ?string $url = null): void
    {
        // Nobody needs to hear about what they just did themselves.
        if (! $user || ! $user->is_active || $user->is(Auth::user())) {
            return;
        }

        if (self::wants($user, 'app', $event)) {
            // Written at once: a computer without a queue worker must show it too.
            $user->notifyNow(Notification::make()->title($title)->body($body)
                ->actions($url ? [Action::make('open')->label('Open')->url($url)] : [])
                ->toDatabase());
        }

        if (self::wants($user, 'email', $event)) {
            MailSettings::apply($user->account);

            if (! MailSettings::canSend()) {
                return;
            }

            try {
                Mail::raw(trim($body."\n\n".$url), fn ($mail) => $mail->to($user->email)->subject($title));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
