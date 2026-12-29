<?php

namespace App\Support;

class Options
{
    /** Job Contract Details (8), observed order. */
    public static function contractTypes(): array
    {
        return [
            'full_time' => 'Full-time',
            'part_time' => 'Part-time',
            'temporary' => 'Temporary',
            'freelance' => 'Freelance',
            'internship' => 'Internship',
            'apprenticeship' => 'Apprenticeship',
            'contractor' => 'Contractor',
            'consultancy' => 'Consultancy',
        ];
    }

    public static function salaryFrequencies(): array
    {
        return ['hourly' => 'Hourly', 'daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'annually' => 'Annually'];
    }

    public static function workTypes(): array
    {
        return ['permanent' => 'Permanent', 'temporary' => 'Temporary', 'contract' => 'Contract', 'intern' => 'Intern'];
    }

    public static function noticePeriods(): array
    {
        $options = [0 => 'Immediately (0)'];
        foreach ([7, 10, 20, 30, 40, 50, 60, 70, 80, 90, 100] as $days) {
            $options[$days] = $days.' Days';
        }

        return $options;
    }

    public static function yearsOfExperience(): array
    {
        $options = ['' => 'N/A', 0 => 'No experience'];
        for ($i = 1; $i <= 10; $i++) {
            $options[$i] = $i.'+ years';
        }

        return $options;
    }

    public static function degrees(): array
    {
        return [
            'high_school_diploma' => 'High School Diploma',
            'associate' => "Associate's",
            'bachelor' => "Bachelor's",
            'master' => "Master's",
            'doctorate' => 'Doctorate',
            'other' => 'Other',
        ];
    }

    public static function guestAccessLevels(): array
    {
        return ['all' => Terminology::text('Share all :client jobs'), 'specific' => 'Only share specific jobs'];
    }

    public static function activityTypes(): array
    {
        return ['call' => 'Call', 'email' => 'Email', 'interview' => 'Interview', 'meeting' => 'Meeting', 'task' => 'Task', 'other' => 'Other'];
    }

    public static function activityPriorities(): array
    {
        return ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];
    }

    public static function activityStatuses(): array
    {
        return ['open' => 'Open', 'completed' => 'Completed'];
    }

    public static function visibilityOptions(): array
    {
        return ['public' => 'Public', 'team' => 'Team', 'private' => 'Private', 'confidential' => 'Confidential'];
    }

    public static function consents(): array
    {
        return ['pending' => 'Pending', 'given' => 'Given', 'refused' => 'Refused'];
    }

    public static function gdprConsents(): array
    {
        return ['pending' => 'Pending', 'given' => 'Given', 'refused' => 'Refused', 'expired' => 'Expired'];
    }

    public static function genderOptions(): array
    {
        return ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
    }

    public static function addressTypes(): array
    {
        return ['home' => 'Home', 'office' => 'Office'];
    }

    public static function currencies(): array
    {
        return [
            'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP', 'INR' => 'INR', 'AED' => 'AED',
            'AUD' => 'AUD', 'CAD' => 'CAD', 'SGD' => 'SGD', 'HKD' => 'HKD', 'JPY' => 'JPY',
            'CHF' => 'CHF', 'MYR' => 'MYR', 'PHP' => 'PHP', 'IDR' => 'IDR', 'THB' => 'THB',
        ];
    }

    public static function socialNetworks(): array
    {
        return ['linkedin' => 'LinkedIn', 'github' => 'GitHub', 'behance' => 'Behance', 'dribbble' => 'Dribbble', 'twitter' => 'X / Twitter', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'other' => 'Other'];
    }

    public static function sources(): array
    {
        return [
            'Sourced via Form' => 'Sourced via Form',
            'Career Page' => 'Career Page',
            'Referral' => 'Referral',
            'Import' => 'Import',
            'Vendor' => 'Vendor',
            'GitHub' => 'GitHub',
            'LinkedIn' => 'LinkedIn',
            'Behance' => 'Behance',
            'Dribbble' => 'Dribbble',
            'Job Board' => 'Job Board',
            'Agency' => 'Agency',
        ];
    }

    /** Report hub cards: agency has 5, company 4. */
    public static function reports(bool $agency): array
    {
        $reports = [
            'candidates' => ['Candidates', 'Candidates added over time and by source.'],
            'hiring-performance' => ['Hiring Performance', 'Time to hire, funnel conversion and stage velocity.'],
            'jobs' => ['Jobs', 'Open/closed jobs by status and aging.'],
            'leaderboard' => ['Leaderboard', Terminology::text('Per-user candidates, submissions, interviews and :placements.')],
        ];

        if ($agency) {
            $reports['sales'] = ['Sales', Terminology::text('Revenue and :placements per :client.')];
        }

        return $reports;
    }

    public static function mergeTagGroups(): array
    {
        return [
            'Candidate' => ['full_name', 'first_name', 'last_name', 'email', 'phone', 'location', 'current_company', 'current_position', 'linkedin_url'],
            'Job' => ['position_name', 'reference', 'location', 'min_salary', 'max_salary', 'currency', 'contract_type', 'open_date'],
            'Client' => ['name', 'website', 'location', 'address', 'industry', 'owner'],
            'Contact' => ['full_name', 'display_name', 'email', 'phone', 'location'],
            'Match' => ['stage', 'ai_score', 'hired_at', 'start_date'],
            'Referrer' => ['name', 'email'],
            'User' => ['name', 'email'],
        ];
    }
}
