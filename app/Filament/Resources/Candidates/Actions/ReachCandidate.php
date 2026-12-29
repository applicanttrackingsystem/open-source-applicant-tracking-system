<?php

namespace App\Filament\Resources\Candidates\Actions;

use App\Models\Candidate;
use App\Models\Contact;
use App\Services\ContactLookup;
use App\Services\SmsSender;
use App\Support\OutsideServices;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Ways to reach someone through a service the account signed up to. Hidden until a key is saved. */
class ReachCandidate
{
    public const SMS_LIMIT = 50;

    private static function message(): Textarea
    {
        return Textarea::make('body')->label('Message')->required()->rows(4)->maxLength(480)
            ->helperText('{{candidate.full_name}} becomes their name. Say who you are. Longer than 160 characters counts as more than one message.');
    }

    private static function maySend(): bool
    {
        return (bool) auth()->user()?->hasPermission('candidates.edit') && OutsideServices::smsReady(auth()->user()->account);
    }

    public static function sms(): Action
    {
        return Action::make('sendSms')->label('Send SMS')->icon('heroicon-o-chat-bubble-left-right')
            ->authorize(fn (): bool => self::maySend())
            ->visible(fn (): bool => self::maySend())
            ->modalHeading(fn (Candidate $record): string => 'Text '.$record->full_name)
            ->modalDescription(fn (Candidate $record): string => ($reason = SmsSender::obstacle($record)) ? "{$record->full_name} {$reason}." : 'Goes to '.SmsSender::number($record).'. Twilio charges for it.')
            ->schema([self::message()])
            ->modalSubmitActionLabel('Send')
            ->action(fn (Candidate $record, array $data) => self::send(collect([$record]), $data['body']));
    }

    public static function bulkSms(): BulkAction
    {
        return BulkAction::make('sms')->label('Send SMS')->icon('heroicon-o-chat-bubble-left-right')
            ->authorize(fn (): bool => self::maySend())
            ->visible(fn (): bool => self::maySend())
            ->modalDescription('One message to each person, at most '.self::SMS_LIMIT.' at a time. People who refused contact, or have no number with a country code, are skipped. Twilio charges for each message.')
            ->schema([self::message()])
            ->modalSubmitActionLabel('Send')
            ->action(fn (Collection $records, array $data) => self::send($records, $data['body']))
            ->deselectRecordsAfterCompletion();
    }

    private static function send(Collection $candidates, string $body): void
    {
        if ($candidates->count() > self::SMS_LIMIT) {
            Notification::make()->title('Select at most '.self::SMS_LIMIT.' candidates')->warning()->send();

            return;
        }

        [$blocked, $fine] = $candidates->partition(fn (Candidate $candidate): bool => SmsSender::obstacle($candidate) !== null);
        $results = $fine->map(fn (Candidate $candidate) => app(SmsSender::class)->send($candidate, $body));
        $failed = $results->where('status', 'failed');

        Notification::make()->title("Sent {$results->where('status', 'sent')->count()}, skipped {$blocked->count()}, failed {$failed->count()}")
            ->body($failed->first()?->error ?? ($blocked->isNotEmpty() ? $blocked->first()->full_name.' '.SmsSender::obstacle($blocked->first()).'.' : null))
            ->color($failed->isEmpty() && $fine->isNotEmpty() ? 'success' : 'warning')->send();
    }

    public static function findEmail(string $permission): Action
    {
        $company = fn (Model $record): ?string => $record instanceof Contact ? $record->organization?->name : $record->current_company;

        return Action::make('findEmail')->label('Find email')->icon('heroicon-o-magnifying-glass')
            ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission($permission))
            ->visible(fn (Model $record): bool => blank($record->email) && auth()->user()?->hasPermission($permission) && OutsideServices::lookupReady(auth()->user()->account))
            ->requiresConfirmation()
            ->modalDescription(fn (Model $record): string => filled($company($record)) ? "Sends the name \"{$record->full_name}\" and company \"{$company($record)}\" to Hunter, and uses one of your searches." : 'Add their company first: Hunter needs it to search.')
            ->action(function (Model $record) use ($company): void {
                if (blank($company($record))) {
                    Notification::make()->title('Add their company first')->warning()->send();

                    return;
                }

                $found = app(ContactLookup::class)->email(auth()->user()->account, $record->full_name, $company($record));

                if ($found['email'] === null) {
                    Notification::make()->title($found['error'] ? 'Search failed' : 'No email found')->body($found['error'])->warning()->send();

                    return;
                }

                $taken = $record::query()->where('email', $found['email'])->first();

                if ($taken) {
                    Notification::make()->title($found['email'].' already belongs to '.$taken->full_name)->warning()->send();

                    return;
                }

                $record->update(['email' => $found['email']]);
                Notification::make()->title('Email saved: '.$found['email'])->body("Hunter is {$found['score']}% sure. Check it before you rely on it.")->success()->send();
            });
    }
}
