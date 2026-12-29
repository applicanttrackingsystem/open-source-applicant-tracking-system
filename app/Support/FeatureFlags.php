<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Support\Facades\Auth;

/**
 * Workspace feature switches (Administration > Features). Stored in accounts.settings.features.
 */
class FeatureFlags
{
    /**
     * Every feature here works and can really be switched off.
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function available(): array
    {
        return [
            'matches' => ['label' => 'Candidate matches', 'description' => 'Link candidates to jobs and move them through a pipeline.'],
            'employment' => ['label' => 'Employment management', 'description' => 'Track hires after the match: start date, probation and leave.'],
            'contacts_and_guests' => ['label' => 'Contacts and guests', 'description' => 'Keep '.mb_strtolower(Terminology::organization()).' contacts and share jobs with guests.'],
            'reports' => ['label' => 'Reports', 'description' => 'The reporting suite under Setup & Insights.'],
            'sourcing' => ['label' => 'Sourcing Hub', 'description' => 'Browse candidates who are not on a job yet and build web searches.'],
            'job_requisitions' => ['label' => 'Job requisitions', 'description' => 'Ask for a new job and have it approved before it opens.'],
            'referrals' => ['label' => 'Referral management', 'description' => 'Adds a "Refer someone" form to each job on your career page.'],
            'automations' => ['label' => 'Automations', 'description' => 'Rules that run when candidates are added, moved or dropped.'],
            'open_api' => ['label' => 'Open API', 'description' => 'API keys, webhooks and the connection for AI assistants.'],
            'vendors' => ['label' => 'Vendor management', 'description' => 'Give outside agencies a private page where they propose candidates.'],
            'profile_enrichment' => ['label' => 'Developer profiles', 'description' => 'Search GitHub and fill profiles from a public GitHub page.'],
            'sms' => ['label' => 'SMS', 'description' => 'Text candidates through your own Twilio number. Needs a key under Outside services.'],
            'contact_lookup' => ['label' => 'Find contact details', 'description' => 'Look up work emails with Hunter. Needs a key under Outside services.'],
        ];
    }

    /** Anything that opens a door to the outside starts switched off. */
    private const OFF_BY_DEFAULT = ['referrals', 'open_api', 'vendors'];

    public static function enabled(string $key, ?Account $account = null): bool
    {
        $value = ($account ?? Auth::user()?->account)?->setting("features.{$key}");

        return $value === null ? ! in_array($key, self::OFF_BY_DEFAULT, true) : (bool) $value;
    }
}
