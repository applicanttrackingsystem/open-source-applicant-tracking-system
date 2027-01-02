<?php

namespace App\Filament\Interview;

use App\Models\JobMatch;
use App\Models\Scorecard;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;

class ScorecardAction
{
    public static function make(): Action
    {
        return Action::make('scorecard')
            ->label('Scorecard')
            ->icon('heroicon-o-star')
            ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('scorecards.create'))
            ->modalHeading(fn (JobMatch $record): string => 'Scorecard for '.$record->candidate?->full_name)
            // Colleagues' scores show only after giving your own, so they do not steer it.
            ->modalContent(fn (JobMatch $record) => view('filament.scorecards.others', [
                'cards' => Scorecard::query()->where('match_id', $record->id)->where('user_id', auth()->id())->exists()
                    ? Scorecard::query()->with('user')->where('match_id', $record->id)->latest()->get()
                    : collect(),
            ]))
            ->fillForm(function (JobMatch $record): array {
                $mine = Scorecard::query()->where('match_id', $record->id)->where('user_id', auth()->id())->first();

                return $mine ? $mine->ratings + ['recommendation' => $mine->recommendation, 'comment' => $mine->comment] : [];
            })
            ->schema([
                ...collect(Scorecard::CRITERIA)->map(fn (string $label, string $key) => ToggleButtons::make($key)->label($label)->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])->inline()->required())->values()->all(),
                Select::make('recommendation')->options(Scorecard::RECOMMENDATIONS)->required()->native(false),
                Textarea::make('comment')->rows(3)->maxLength(2000),
            ])
            ->action(function (JobMatch $record, array $data): void {
                Scorecard::query()->updateOrCreate(
                    ['match_id' => $record->id, 'user_id' => auth()->id()],
                    [
                        'account_id' => $record->account_id,
                        'ratings' => collect(Scorecard::CRITERIA)->keys()->mapWithKeys(fn (string $key) => [$key => (int) $data[$key]])->all(),
                        'recommendation' => $data['recommendation'],
                        'comment' => $data['comment'] ?? null,
                    ],
                );
                Notification::make()->title('Scorecard saved')->success()->send();
            });
    }
}
