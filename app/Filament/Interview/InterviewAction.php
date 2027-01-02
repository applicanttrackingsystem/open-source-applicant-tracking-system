<?php

namespace App\Filament\Interview;

use App\Models\Interview;
use App\Models\JobMatch;
use App\Services\AiAssist;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/** Invite a candidate on a job to answer questions in writing or by voice. */
class InterviewAction
{
    public const DAYS = 7;

    public static function make(): Action
    {
        return Action::make('aiInterview')
            ->label('Interview by link')
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('interviews.create'))
            ->modalHeading(fn (JobMatch $record): string => 'Interview for '.$record->candidate?->full_name)
            ->modalDescription('The candidate answers on a private page, in writing or by voice. Answers are saved on their profile. Nothing is scored automatically.')
            ->schema(fn (JobMatch $record): array => [
                Radio::make('mode')->label('They answer')->options(['written' => 'In writing', 'voice' => 'By voice, recorded in their browser'])->default('written')->required()->inline(),
                Textarea::make('questions')->label('Questions, one per line')->rows(7)->required()->maxLength(4000)
                    ->hintAction(Action::make('draft')->label('Draft with AI')->icon('heroicon-m-sparkles')
                        ->action(function (Set $set) use ($record): void {
                            $questions = app(AiAssist::class)->interviewQuestions(auth()->user()->account, $record->job);

                            if ($questions === []) {
                                Notification::make()->title('No questions drafted')->body('Check Administration > AI settings, or type your own.')->warning()->send();

                                return;
                            }

                            $set('questions', implode("\n", $questions));
                        })),
                Toggle::make('email')->label('Mail the link to '.($record->candidate?->email ?? 'the candidate'))
                    ->visible(filled($record->candidate?->email) && MailSettings::configured(auth()->user()->account)),
            ])
            ->modalSubmitActionLabel('Create interview link')
            ->action(function (JobMatch $record, array $data): void {
                $questions = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['questions']))));

                $interview = Interview::query()->create([
                    'account_id' => $record->account_id,
                    'match_id' => $record->id,
                    'mode' => $data['mode'],
                    'questions' => array_slice($questions, 0, 12),
                    'created_by' => auth()->id(),
                ]);

                $link = self::link($interview);
                $sent = false;

                if ($data['email'] ?? false) {
                    MailSettings::apply(auth()->user()->account);

                    try {
                        Mail::raw("Hello {$record->candidate->full_name},\n\nPlease answer a few questions for {$record->job->position_name}. The link works for ".self::DAYS." days:\n\n{$link}",
                            fn ($mail) => $mail->to($record->candidate->email)->subject('Questions for your application'));
                        $sent = true;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }

                Notification::make()->title($sent ? 'Interview mailed to the candidate' : 'Interview link ready: copy and send it')
                    ->body($link)->success()->persistent()->send();
            });
    }

    public static function link(Interview $interview): string
    {
        return URL::temporarySignedRoute('interview.answer', now()->addDays(self::DAYS), ['interview' => $interview->id]);
    }
}
