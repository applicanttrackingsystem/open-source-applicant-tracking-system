<?php

namespace App\Filament\Interview;

use App\Services\AiAssist;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/** Paste a transcript or rough notes, get a tidy note to check and save. */
class MeetingNotes
{
    public static function action(): Action
    {
        return Action::make('meetingNotes')
            ->label('Meeting notes')
            ->icon('heroicon-o-sparkles')
            ->color('gray')
            ->modalDescription('The AI provider chosen in AI settings receives the text you paste. Get the permission of the people in the meeting first.')
            ->schema([
                Textarea::make('transcript')->label('Transcript or rough notes')->rows(8)->maxLength(20000)
                    ->hintAction(Action::make('summarise')->label('Write summary with AI')->icon('heroicon-m-sparkles')
                        ->action(function (Get $get, Set $set): void {
                            $account = auth()->user()->account;
                            $summary = filled($get('transcript')) ? app(AiAssist::class)->meetingSummary($account, $get('transcript')) : null;

                            if ($summary === null) {
                                Notification::make()->title(app(AiAssist::class)->available($account) ? 'Paste some text, then try again' : 'Choose an AI provider under Administration > AI settings')->warning()->send();

                                return;
                            }

                            $set('body', $summary);
                        })),
                Textarea::make('body')->label('Note to save')->rows(10)->required(),
            ])
            ->action(function (array $data, $livewire): void {
                $livewire->getOwnerRecord()->notes()->create([
                    'account_id' => auth()->user()->account_id,
                    'created_by' => auth()->id(),
                    'visibility' => 'private',
                    'body' => $data['body'],
                ]);

                Notification::make()->title('Note saved')->success()->send();
            });
    }
}
