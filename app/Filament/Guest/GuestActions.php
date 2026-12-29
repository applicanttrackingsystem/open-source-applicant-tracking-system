<?php

namespace App\Filament\Guest;

use App\Enums\GuestStatus;
use App\Models\Contact;
use App\Services\GuestInvitations;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class GuestActions
{
    /** Sends the invitation and says truthfully what happened. */
    public static function deliver(Contact $contact): void
    {
        if (app(GuestInvitations::class)->send($contact)) {
            Notification::make()->title('Invitation sent to '.$contact->email)->success()->send();

            return;
        }

        Notification::make()->title('Invitation not sent: no working mail server')
            ->body('Set one up under Administration > Mail server, or copy the invitation link and send it yourself.')
            ->warning()->persistent()->send();
    }

    public static function send(): Action
    {
        return Action::make('sendInvitation')
            ->label('Send invitation')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (Contact $record): bool => self::allowed($record))
            ->requiresConfirmation()
            ->modalDescription(fn (Contact $record): string => 'Mail a sign-in link to '.$record->email.'.')
            ->action(fn (Contact $record) => self::deliver($record));
    }

    public static function link(): Action
    {
        return Action::make('invitationLink')
            ->label('Invitation link')
            ->icon(Heroicon::OutlinedLink)
            ->visible(fn (Contact $record): bool => self::allowed($record))
            ->modalHeading('Invitation link')
            ->modalDescription('Anyone holding this link sees this guest page, so send it only to the guest.')
            ->fillForm(fn (Contact $record): array => ['link' => app(GuestInvitations::class)->link($record)])
            ->schema([TextInput::make('link')->readOnly()->copyable()])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    private static function allowed(Contact $record): bool
    {
        return in_array($record->guest_status, [GuestStatus::Invited, GuestStatus::Active], true)
            && filled($record->email)
            && (bool) auth()->user()?->can('update', $record);
    }
}
