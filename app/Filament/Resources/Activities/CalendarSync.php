<?php

namespace App\Filament\Resources\Activities;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** A private address that an outside calendar subscribes to. */
class CalendarSync
{
    public static function action(): Action
    {
        return Action::make('calendarSync')
            ->label('Calendar sync')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('gray')
            ->modalDescription('In Google Calendar choose "Add calendar > From URL" and paste this address. Outlook and Apple Calendar have the same option. It is one way: changes made there do not come back. Keep the address private.')
            ->fillForm(fn (): array => ['link' => self::link()])
            ->schema([TextInput::make('link')->label('Calendar address')->readOnly()->copyable()])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions([
                Action::make('resetCalendarLink')->label('Make a new address')->color('danger')->requiresConfirmation()
                    ->modalDescription('The old address stops working.')
                    ->cancelParentActions()
                    ->action(function (): void {
                        self::link(reset: true);
                        Notification::make()->title('New calendar address made')->success()->send();
                    }),
            ]);
    }

    public static function link(bool $reset = false): string
    {
        $user = auth()->user();
        $preferences = $user->preferences ?? [];

        if ($reset || blank($preferences['calendar_token'] ?? null)) {
            $preferences['calendar_token'] = Str::random(40);
            $user->update(['preferences' => $preferences]);
        }

        return route('feeds.calendar', ['user' => $user->id, 'token' => $preferences['calendar_token']]);
    }
}
