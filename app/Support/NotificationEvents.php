<?php

namespace App\Support;

use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Interview;
use App\Models\Job;
use App\Models\Note;
use App\Models\Organization;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Facades\Auth;

/** Watches records for the things people ask to be told about. */
class NotificationEvents
{
    public static function register(): void
    {
        foreach ([Candidate::class => ['candidate', 'full_name'], Job::class => ['job', 'position_name'], Organization::class => [null, 'name'], Contact::class => ['contact', 'full_name']] as $model => [$label, $name]) {
            $model::updated(function ($record) use ($label, $name): void {
                // Only a person handing a record over counts, not imports or seeding.
                if (Auth::check() && $record->wasChanged('owner_id') && $record->owner_id) {
                    $label ??= strtolower(Terminology::organization());
                    Notifier::send(User::query()->find($record->owner_id), 'assignments', "A {$label} was assigned to you", (string) $record->{$name});
                }
            });
        }

        // "@Full Name" or "@email" in a note tells that colleague.
        Note::created(function (Note $note): void {
            if (! str_contains($note->body, '@')) {
                return;
            }

            $text = mb_strtolower(strip_tags($note->body));

            User::query()->where('account_id', $note->account_id)->where('is_active', true)->get()
                ->filter(fn (User $user) => str_contains($text, '@'.mb_strtolower($user->displayName())) || str_contains($text, '@'.mb_strtolower($user->email)))
                ->each(fn (User $user) => Notifier::send($user, 'mentions', 'You were mentioned in a note', str(strip_tags($note->body))->limit(200)->toString()));
        });

        Interview::updated(function (Interview $interview): void {
            if ($interview->wasChanged('submitted_at') && $interview->submitted_at) {
                Notifier::send(User::query()->find($interview->created_by), 'interviews', 'Interview answers received', 'A candidate answered your interview. The answers are on their profile.');
            }
        });
    }
}
