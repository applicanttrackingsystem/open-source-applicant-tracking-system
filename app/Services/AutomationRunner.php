<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Automation;
use App\Models\Candidate;
use App\Models\EmailMessage;
use App\Models\EmailTemplate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use App\Support\FeatureFlags;
use App\Support\MailSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Runs the rules under Administration > Automations. Events may come from a
 * visitor on the career page, so every query names the account itself.
 */
class AutomationRunner
{
    /** A rule's own changes must not set off more rules. */
    private static bool $running = false;

    public function run(string $trigger, Candidate|JobMatch $record): void
    {
        if (self::$running || ! FeatureFlags::enabled('automations', $record->account)) {
            return;
        }

        $match = $record instanceof JobMatch ? $record : null;
        $candidate = $match ? Candidate::query()->withoutGlobalScopes()->find($match->candidate_id) : $record;
        $job = $match ? Job::query()->withoutGlobalScopes()->find($match->job_id) : null;

        if (! $candidate) {
            return;
        }

        self::$running = true;

        try {
            $rules = Automation::query()->withoutGlobalScope('account')
                ->where('account_id', $record->account_id)->where('trigger', $trigger)->where('is_active', true)->get();

            foreach ($rules as $rule) {
                if (! $this->applies($rule, $match)) {
                    continue;
                }

                try {
                    $this->perform($rule, $candidate, $job, $match);
                    $rule->forceFill(['run_count' => $rule->run_count + 1, 'last_run_at' => now(), 'last_error' => null])->save();
                } catch (Throwable $exception) {
                    // One broken rule must not stop the person's own work.
                    report($exception);
                    $rule->forceFill(['last_run_at' => now(), 'last_error' => Str::limit($exception->getMessage(), 480)])->save();
                }
            }
        } finally {
            self::$running = false;
        }
    }

    private function applies(Automation $rule, ?JobMatch $match): bool
    {
        $job = $rule->conditions['job_id'] ?? null;
        $stage = $rule->conditions['stage'] ?? null;

        return (blank($job) || (int) $job === (int) $match?->job_id)
            && (blank($stage) || $stage === $match?->stage()->value('name'));
    }

    private function perform(Automation $rule, Candidate $candidate, ?Job $job, ?JobMatch $match): void
    {
        $settings = $rule->settings ?? [];
        $account = $rule->account_id;
        $fill = fn (?string $text): string => strtr((string) $text, [
            '{{candidate.full_name}}' => $candidate->full_name,
            '{{job.position_name}}' => $job?->position_name ?? '',
            '{{match.stage}}' => $match?->stage()->value('name') ?? '',
        ]);
        $person = function () use ($settings, $account, $candidate, $job, $rule): User {
            $id = filled($settings['user_id'] ?? null) ? $settings['user_id'] : ($job?->owner_id ?? $candidate->owner_id ?? $rule->created_by);

            return User::query()->where('account_id', $account)->findOrFail($id);
        };

        match ($rule->action) {
            'notify' => Notifier::send($person(), 'stage_changes', $rule->name, $fill($settings['message'] ?? '') ?: $candidate->full_name),
            'tag' => $candidate->tags()->syncWithoutDetaching([
                Tag::query()->withoutGlobalScope('account')->firstOrCreate(['account_id' => $account, 'entity_type' => 'candidate', 'name' => trim($settings['tag'] ?? '')])->id,
            ]),
            'task' => Activity::query()->create([
                'account_id' => $account,
                'title' => Str::limit($fill($settings['message'] ?? '') ?: $rule->name, 250),
                'type' => 'task',
                'entity_type' => 'candidate',
                'entity_id' => $candidate->id,
                'starts_at' => now()->addDays((int) ($settings['days'] ?? 1)),
                'created_by' => $rule->created_by,
            ])->assignees()->sync([$person()->id]),
            'note' => Note::query()->create([
                'account_id' => $account,
                'entity_type' => 'candidate',
                'entity_id' => $candidate->id,
                'body' => $fill($settings['message'] ?? ''),
                'visibility' => 'private',
                'created_by' => $rule->created_by,
            ]),
            'email' => $this->email($rule, $candidate, $fill),
            default => throw new RuntimeException("Unknown action {$rule->action}."),
        };
    }

    private function email(Automation $rule, Candidate $candidate, callable $fill): void
    {
        if (blank($candidate->email) || $candidate->email_consent === 'refused') {
            return;
        }

        $template = EmailTemplate::query()->where('account_id', $rule->account_id)->findOrFail($rule->settings['template_id'] ?? 0);
        MailSettings::apply($rule->account);

        if (! MailSettings::canSend() && ! app()->runningUnitTests()) {
            throw new RuntimeException('Email not sent: no mail server is set up.');
        }

        $subject = $fill($template->subject) ?: $template->name;
        $body = trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $fill($template->body)))));
        Mail::raw($body, fn ($mail) => $mail->to($candidate->email)->subject($subject));
        EmailMessage::log($candidate, $subject, $body);
    }
}
