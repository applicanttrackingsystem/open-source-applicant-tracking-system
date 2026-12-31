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

    /**
     * Phone countries: ISO-3166 alpha-2 code => "Country (+dial)".
     *
     * @return array<string, string>
     */
    public static function phoneCountries(): array
    {
        $dial = [
            'US' => ['United States', '1'], 'CA' => ['Canada', '1'], 'GB' => ['United Kingdom', '44'],
            'IE' => ['Ireland', '353'], 'DE' => ['Germany', '49'], 'FR' => ['France', '33'],
            'ES' => ['Spain', '34'], 'PT' => ['Portugal', '351'], 'IT' => ['Italy', '39'],
            'NL' => ['Netherlands', '31'], 'BE' => ['Belgium', '32'], 'CH' => ['Switzerland', '41'],
            'AT' => ['Austria', '43'], 'SE' => ['Sweden', '46'], 'NO' => ['Norway', '47'],
            'DK' => ['Denmark', '45'], 'FI' => ['Finland', '358'], 'PL' => ['Poland', '48'],
            'CZ' => ['Czechia', '420'], 'RO' => ['Romania', '40'], 'GR' => ['Greece', '30'],
            'UA' => ['Ukraine', '380'], 'RU' => ['Russia', '7'], 'TR' => ['Turkey', '90'],
            'IN' => ['India', '91'], 'PK' => ['Pakistan', '92'], 'BD' => ['Bangladesh', '880'],
            'LK' => ['Sri Lanka', '94'], 'NP' => ['Nepal', '977'], 'CN' => ['China', '86'],
            'HK' => ['Hong Kong', '852'], 'TW' => ['Taiwan', '886'], 'JP' => ['Japan', '81'],
            'KR' => ['South Korea', '82'], 'SG' => ['Singapore', '65'], 'MY' => ['Malaysia', '60'],
            'ID' => ['Indonesia', '62'], 'TH' => ['Thailand', '66'], 'VN' => ['Vietnam', '84'],
            'PH' => ['Philippines', '63'], 'AU' => ['Australia', '61'], 'NZ' => ['New Zealand', '64'],
            'AE' => ['United Arab Emirates', '971'], 'SA' => ['Saudi Arabia', '966'], 'QA' => ['Qatar', '974'],
            'KW' => ['Kuwait', '965'], 'BH' => ['Bahrain', '973'], 'OM' => ['Oman', '968'],
            'IL' => ['Israel', '972'], 'EG' => ['Egypt', '20'], 'ZA' => ['South Africa', '27'],
            'NG' => ['Nigeria', '234'], 'KE' => ['Kenya', '254'], 'GH' => ['Ghana', '233'],
            'MA' => ['Morocco', '212'], 'BR' => ['Brazil', '55'], 'MX' => ['Mexico', '52'],
            'AR' => ['Argentina', '54'], 'CL' => ['Chile', '56'], 'CO' => ['Colombia', '57'],
            'PE' => ['Peru', '51'],
        ];

        $options = [];
        foreach ($dial as $iso => [$name, $code]) {
            $options[$iso] = $name.' (+'.$code.')';
        }
        asort($options);

        return $options;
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
