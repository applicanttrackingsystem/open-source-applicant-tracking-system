<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CareerPage;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipeline;
use App\Models\Referral;
use Illuminate\Database\Eloquent\Builder;

/**
 * The public side of the career page. Visitors are not signed in, so the usual
 * account scope is inactive and every query here names the account itself.
 */
class CareerApplications
{
    public const THEME = [
        'color' => '#2563eb', 'logo' => null, 'headline' => '', 'about' => '', 'website' => '', 'privacy_url' => '',
        'thanks' => '', 'show_salary' => false, 'phone_required' => false, 'resume_required' => true, 'google_jobs' => true,
    ];

    public function page(string $slug): CareerPage
    {
        return CareerPage::query()->withoutGlobalScope('account')
            ->where('slug', $slug)->where('is_enabled', true)->firstOrFail();
    }

    /** Only jobs that are published, active and not archived are ever public. */
    public function jobs(CareerPage $page): Builder
    {
        return Job::query()->withoutGlobalScope('account')
            ->where('account_id', $page->account_id)
            ->where('is_published', true)
            ->where('is_archived', false)
            ->where('status', 'active');
    }

    /**
     * Someone already on file keeps their details: a visitor who only knows an
     * email address must not be able to rewrite that record.
     *
     * @param  array{full_name: string, email: string, phone: ?string, location: ?string, message: ?string}  $data
     */
    public function apply(Job $job, array $data, ?string $resumePath, ?string $resumeName, string $source = 'Career Page', bool $consented = true): Candidate
    {
        // Records need a member of staff as their author: the job's owner stands in.
        $staff = $job->owner_id ?? $job->created_by;

        $candidate = Candidate::query()->withoutGlobalScope('account')
            ->where('account_id', $job->account_id)
            ->where('email', $data['email'])
            ->first();

        $candidate ??= Candidate::query()->create([
            'account_id' => $job->account_id,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'location' => $data['location'],
            'description' => $data['message'],
            'source' => $source,
            'owner_id' => $staff,
            'created_by' => $staff,
            // Someone referred by a friend has not agreed to anything yet.
            'gdpr_consent' => $consented ? 'given' : 'pending',
            'gdpr_consent_date' => $consented ? now() : null,
        ]);

        if ($resumePath) {
            $candidate->attachments()->create([
                'account_id' => $job->account_id,
                'kind' => 'resume',
                'file_name' => $resumeName ?? basename($resumePath),
                'storage_path' => $resumePath,
                'uploaded_by' => $staff,
                'uploaded_at' => now(),
            ]);
        }

        $applied = JobMatch::query()->withoutGlobalScope('account')
            ->where('job_id', $job->id)->where('candidate_id', $candidate->id)->exists();

        if (! $applied) {
            $job->setRelation('pipeline', JobPipeline::query()->withoutGlobalScope('account')
                ->with('stages')->find($job->pipeline_id));

            app(MatchService::class)->addToJob($candidate->id, $job);
        }

        return $candidate;
    }

    /** @param array{full_name: string, email: string, phone: ?string, message: ?string, referrer_name: string, referrer_email: string} $data */
    public function refer(Job $job, array $data, ?string $resumePath, ?string $resumeName): void
    {
        $candidate = $this->apply($job, ['location' => null, 'message' => null] + $data, $resumePath, $resumeName, 'Referral', false);

        // The first person to refer someone to a job keeps the credit.
        Referral::query()->withoutGlobalScope('account')->firstOrCreate(
            ['job_id' => $job->id, 'candidate_id' => $candidate->id],
            ['account_id' => $job->account_id, 'referrer_name' => $data['referrer_name'], 'referrer_email' => $data['referrer_email'], 'message' => $data['message']],
        );

        if ($candidate->wasRecentlyCreated) {
            $candidate->update(['referrer_name' => $data['referrer_name']]);
        }
    }

    /** @return array<string, mixed> the look of the page, with every key present */
    public static function theme(CareerPage $page): array
    {
        return array_merge(self::THEME, array_filter($page->theme_json ?? [], fn ($value) => $value !== null));
    }
}
