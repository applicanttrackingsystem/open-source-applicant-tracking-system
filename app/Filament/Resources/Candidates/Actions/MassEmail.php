<?php

namespace App\Filament\Resources\Candidates\Actions;

use App\Models\Candidate;
use App\Models\EmailMessage;
use App\Support\MailSettings;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** One separate message to each selected candidate, so nobody sees the others. */
class MassEmail
{
    public const LIMIT = 100;

    public static function make(): BulkAction
    {
        return BulkAction::make('email')
            ->label('Send email')
            ->icon('heroicon-o-envelope')
            ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.edit'))
            ->modalDescription('Each candidate gets their own copy. Those without an email address, or who refused email, are skipped. {{candidate.full_name}} becomes their name. At most '.self::LIMIT.' at a time.')
            ->schema([
                TextInput::make('subject')->required()->maxLength(200),
                Textarea::make('body')->label('Message')->required()->rows(8)->maxLength(10000),
            ])
            ->modalSubmitActionLabel('Send')
            ->action(fn (Collection $records, array $data) => self::send($records, $data['subject'], $data['body']))
            ->deselectRecordsAfterCompletion();
    }

    public static function send(Collection $candidates, string $subject, string $body): void
    {
        MailSettings::apply(auth()->user()->account);

        if (! MailSettings::canSend() && ! app()->runningUnitTests()) {
            Notification::make()->title('Nothing sent: no mail server is set up')->body('Set one up under Administration > Mail server.')->warning()->send();

            return;
        }

        if ($candidates->count() > self::LIMIT) {
            Notification::make()->title('Select at most '.self::LIMIT.' candidates')->warning()->send();

            return;
        }

        $sent = $skipped = $failed = 0;

        foreach ($candidates as $candidate) {
            /** @var Candidate $candidate */
            if (blank($candidate->email) || $candidate->email_consent === 'refused') {
                $skipped++;

                continue;
            }

            try {
                Mail::raw(str_replace('{{candidate.full_name}}', $candidate->full_name, $body), fn ($mail) => $mail
                    ->to($candidate->email)
                    ->replyTo(auth()->user()->email)
                    ->subject(str_replace('{{candidate.full_name}}', $candidate->full_name, $subject)));
                EmailMessage::log($candidate, str_replace('{{candidate.full_name}}', $candidate->full_name, $subject), str_replace('{{candidate.full_name}}', $candidate->full_name, $body));
                $sent++;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        Notification::make()->title("Sent {$sent}, skipped {$skipped}, failed {$failed}")->success()->send();
    }
}
