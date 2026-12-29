<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPublication;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webhook;
use App\Services\AuditLogger;
use App\Services\AutomationRunner;
use App\Services\HistoryLogger;
use App\Services\WebhookSender;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

/** The one place that turns saved records into logs, webhooks and automations. */
class RecordEvents
{
    public static function register(): void
    {
        self::logs();
        self::security();

        Candidate::created(fn (Candidate $candidate) => self::happened('candidate.created', $candidate));
        JobMatch::created(fn (JobMatch $match) => self::happened('match.created', $match));
        JobMatch::updated(function (JobMatch $match): void {
            if ($match->wasChanged('stage_id')) {
                $match->unsetRelation('stage');
                self::happened('match.stage_changed', $match);
            }

            if ($match->wasChanged('is_dropped') && $match->is_dropped) {
                self::happened('match.dropped', $match);
            }
        });
        Job::created(function (Job $job): void {
            self::happened('job.created', $job);
            self::publication($job);
        });
        Job::updated(function (Job $job): void {
            if ($job->wasChanged('status')) {
                self::happened('job.status_changed', $job);
            }

            if ($job->wasChanged(['is_published', 'status', 'is_archived'])) {
                self::publication($job);
            }
        });
    }

    private static bool $quiet = false;

    /** Runs bulk work without webhooks and automations. Logs are still written. */
    public static function quietly(callable $work): mixed
    {
        $before = self::$quiet;
        self::$quiet = true;

        try {
            return $work();
        } finally {
            self::$quiet = $before;
        }
    }

    private static function happened(string $event, Candidate|Job|JobMatch $record): void
    {
        if (self::$quiet) {
            return;
        }

        // Webhooks wait until the page is sent, so a slow receiver never slows anyone down.
        $hooks = FeatureFlags::enabled('open_api', $record->account)
            ? Webhook::query()->withoutGlobalScope('account')->where('account_id', $record->account_id)->where('is_active', true)->get()
                ->filter(fn (Webhook $hook) => in_array($event, $hook->events ?? [], true))
            : collect();

        if ($hooks->isNotEmpty()) {
            $data = self::payload($record);
            dispatch(fn () => $hooks->each(fn (Webhook $hook) => app(WebhookSender::class)->send($hook, $event, $data)))->afterResponse();
        }

        if (! $record instanceof Job) {
            app(AutomationRunner::class)->run($event, $record);
        }
    }

    /** @return array<string, mixed> */
    public static function payload(Candidate|Job|JobMatch $record): array
    {
        return match (true) {
            $record instanceof Candidate => ['candidate_id' => $record->id, 'reference' => $record->reference, 'full_name' => $record->full_name, 'email' => $record->email, 'source' => $record->source],
            $record instanceof Job => ['job_id' => $record->id, 'reference' => $record->reference, 'position_name' => $record->position_name, 'status' => $record->status?->value ?? $record->getRawOriginal('status')],
            default => [
                'match_id' => $record->id,
                'candidate_id' => $record->candidate_id,
                'job_id' => $record->job_id,
                'stage' => $record->stage()->value('name'),
                'is_dropped' => (bool) $record->is_dropped,
            ],
        };
    }

    /** Remembers when a job went on and off the career page. */
    private static function publication(Job $job): void
    {
        $live = $job->is_published && ! $job->is_archived && $job->fresh()?->isOpen();
        $open = JobPublication::query()->where('job_id', $job->id)->where('channel', 'career_page')->whereNull('unpublished_at')->first();

        if ($live && ! $open) {
            JobPublication::query()->create(['job_id' => $job->id, 'channel' => 'career_page', 'board_name' => 'Career page', 'published_at' => now()]);
        } elseif (! $live && $open) {
            $open->update(['unpublished_at' => now()]);
        }
    }

    private static function logs(): void
    {
        $watched = [
            Candidate::class => ['candidate', 'full_name'],
            Job::class => ['job', 'position_name'],
            Organization::class => ['client', 'name'],
            Contact::class => ['contact', 'full_name'],
            Folder::class => ['folder', 'name'],
        ];

        foreach ($watched as $model => [$label, $name]) {
            $log = function (string $action, string $verb) use ($label, $name): \Closure {
                return function (Model $record) use ($action, $verb, $label, $name): void {
                    if ($user = Auth::user()) {
                        $label = $record instanceof Organization ? strtolower(Terminology::organization()) : $label;
                        HistoryLogger::log($record, $action, "{$user->displayName()} {$verb} the {$label} {$record->{$name}}", [], $user);
                    }
                };
            };

            $model::created($log('created', 'created'));
            $model::updated(function (Model $record) use ($log): void {
                // Ignore bookkeeping, and stage moves that write their own line.
                $fields = array_diff(array_keys($record->getChanges()), ['updated_at', 'updated_by', 'stage_id', 'deleted_at', 'code']);

                if ($fields !== []) {
                    $log('updated', 'updated')($record);
                }
            });
            $model::deleted(function (Model $record) use ($log): void {
                if (! method_exists($record, 'isForceDeleting') || ! $record->isForceDeleting()) {
                    $log('archived', 'archived')($record);
                }
            });
        }
    }

    private static function security(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                AuditLogger::write('Signed in', $event->user);
            }
        });
        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->user instanceof User) {
                AuditLogger::write('Failed sign-in', $event->user);
            }
        });

        User::created(fn (User $user) => Auth::check() ? AuditLogger::write('User created', Auth::user(), ['user' => $user->email]) : null);
        User::updated(function (User $user): void {
            $changed = array_values(array_intersect(array_keys($user->getChanges()), ['email', 'password', 'is_active', 'app_authentication_secret']));

            if ($changed !== [] && Auth::check()) {
                AuditLogger::write('User changed', Auth::user(), ['user' => $user->email, 'fields' => $changed]);
            }
        });

        Account::updated(function (Account $account): void {
            if (! Auth::check()) {
                return;
            }

            // Names only: settings hold passwords and keys.
            $before = json_decode((string) ($account->getPrevious()['settings'] ?? ''), true) ?: [];
            $after = $account->settings ?? [];
            $keys = array_filter(array_unique([...array_keys($before), ...array_keys($after)]), fn ($key) => ($before[$key] ?? null) != ($after[$key] ?? null));
            $fields = array_diff(array_keys($account->getChanges()), ['updated_at', 'settings']);

            if ($keys !== [] || $fields !== []) {
                AuditLogger::write('Settings changed', Auth::user(), ['fields' => array_values([...$fields, ...($account->wasChanged('settings') ? $keys : [])])]);
            }
        });
    }
}
