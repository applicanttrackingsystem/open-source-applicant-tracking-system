<?php

namespace App\Filament\Career;

use App\Models\CareerPage;
use App\Models\Job;
use App\Services\CareerApplications;
use Illuminate\Support\Facades\Storage;

/** The hidden description that lets Google show a job in its own job search. */
class JobPosting
{
    private const TYPES = ['full_time' => 'FULL_TIME', 'part_time' => 'PART_TIME', 'temporary' => 'TEMPORARY', 'internship' => 'INTERN', 'contractor' => 'CONTRACTOR', 'freelance' => 'CONTRACTOR'];

    /** @return array<string, mixed>|null */
    public static function for(Job $job, CareerPage $page): ?array
    {
        $theme = CareerApplications::theme($page);

        if (! $theme['google_jobs'] || blank($job->description)) {
            return null;
        }

        return array_filter([
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => $job->position_name,
            'description' => (string) str($job->description)->sanitizeHtml(),
            'identifier' => ['@type' => 'PropertyValue', 'name' => $page->account->name, 'value' => $job->reference],
            'datePosted' => ($job->open_date ?? $job->created_at)?->toDateString(),
            'validThrough' => $job->expected_close_date?->endOfDay()->toIso8601String(),
            'employmentType' => self::TYPES[$job->contract_type] ?? 'OTHER',
            'hiringOrganization' => array_filter(['@type' => 'Organization', 'name' => $page->account->name, 'sameAs' => $theme['website'], 'logo' => $theme['logo'] ? Storage::disk('public')->url($theme['logo']) : null]),
            'jobLocation' => $job->location ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $job->location]] : null,
            'jobLocationType' => $job->is_remote ? 'TELECOMMUTE' : null,
            'baseSalary' => $theme['show_salary'] && $job->min_salary && $job->salary_frequency ? ['@type' => 'MonetaryAmount', 'currency' => $job->currency, 'value' => array_filter([
                '@type' => 'QuantitativeValue', 'minValue' => (float) $job->min_salary, 'maxValue' => (float) $job->max_salary ?: null,
                'unitText' => ['hourly' => 'HOUR', 'daily' => 'DAY', 'weekly' => 'WEEK', 'monthly' => 'MONTH', 'annually' => 'YEAR'][$job->salary_frequency] ?? null,
            ])] : null,
            'directApply' => true,
        ], fn ($value) => $value !== null);
    }
}
