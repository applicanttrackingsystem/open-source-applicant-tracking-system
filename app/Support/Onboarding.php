<?php

namespace App\Support;

use App\Models\Account;

class Onboarding
{
    public const SYSTEM_TYPES = [
        'agency' => ['Recruitment agency', 'You hire for client companies and track placements.'],
        'company' => ['In-house hiring', 'You hire for your own company or HR team.'],
    ];

    public const STARTS = [
        'career_page' => ['Build your career page', 'Publish your open jobs and collect applications.', '/administration/career-page'],
        'source' => ['Source candidates', 'Find and add people to your talent pool.', '/sourcing'],
        'centralize' => ['Centralize your data', 'Bring all your recruitment data into one place.', '/administration/data-imports'],
        'collaborate' => ['Collaborate with your team', 'Invite colleagues and set their roles.', '/administration/users'],
        'automate' => ['Automate your workflow', 'Set up pipelines and email templates.', '/administration/pipelines'],
    ];

    public const ROLES = ['Business Owner', 'Team Leader', 'Team Member', 'Freelancer', 'Director', 'C-Level', 'VP', 'Candidate', 'Other'];

    public const EXPERIENCE = ['Never used any tool', 'Spreadsheets', 'ATS', 'Other'];

    public const SOURCES = ['Search Engine', 'LinkedIn', 'Review sites', 'Blog or online article', 'Personal recommendation', 'YouTube', 'Social media', 'I used Open ATS before', 'I do not remember', 'Other'];

    public static function completed(Account $account): bool
    {
        return filled($account->setting('onboarding.completed_at'));
    }

    public static function showWelcome(Account $account): bool
    {
        return self::completed($account) && blank($account->setting('onboarding.welcome_dismissed_at'));
    }

    /** @param array<string, mixed> $values */
    public static function save(Account $account, array $values): void
    {
        $settings = $account->settings ?? [];
        $settings['onboarding'] = array_merge($settings['onboarding'] ?? [], $values);

        $account->update(['settings' => $settings]);
    }
}
