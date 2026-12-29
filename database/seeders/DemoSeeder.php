<?php

namespace Database\Seeders;

use App\Enums\JobStatus;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Automation;
use App\Models\Candidate;
use App\Models\CareerPage;
use App\Models\Contact;
use App\Models\DropReason;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Models\Folder;
use App\Models\Industry;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipeline;
use App\Models\JobPipelineStage;
use App\Models\JobRequisition;
use App\Models\Note;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\Role;
use App\Models\Scorecard;
use App\Models\Skill;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\User;
use App\Services\MatchService;
use App\Services\WorkspaceInstaller;
use App\Support\RecordEvents;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification as StoredNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A busy recruitment agency, to look around in. Every person and company is invented.
 * Run it with "php artisan app:install --demo".
 */
class DemoSeeder extends Seeder
{
    public const EMAIL = 'demo@openats.test';

    public const PASSWORD = 'password';

    private const CLIENTS = [
        // name, website, location, industry, stage, owner, about
        ['Harbor Bank', 'harborbank.example.com', 'London, United Kingdom', 'Finance', 'Signed', 0, 'A retail bank with 40 branches. The bank is moving its services to the web.'],
        ['Greenfield Foods', 'greenfield.example.com', 'Amsterdam, Netherlands', 'Manufacturing', 'Signed', 1, 'Makes plant-based food for shops in nine countries.'],
        ['Skyline Travel', 'skylinetravel.example.com', 'Dubai, United Arab Emirates', 'Hospitality', 'Signed', 2, 'Sells flights and hotels to business travellers.'],
        ['Medilink Clinics', 'medilink.example.com', 'Bengaluru, India', 'Healthcare', 'Negotiation', 0, 'Runs 22 clinics and an online booking service.'],
        ['Brightway Schools', 'brightway.example.com', 'Toronto, Canada', 'Education', 'Engaged', 1, 'A group of private schools with 6,000 students.'],
        ['Volt Energy', 'voltenergy.example.com', 'Berlin, Germany', 'Energy', 'Lead', 2, 'Builds charging stations for electric cars.'],
    ];

    private const JOBS = [
        // title, client, status, location, remote, headcount, min, max, currency, days open, owner, published
        ['Senior Backend Engineer', 0, 'active', 'London, United Kingdom', false, 2, 75000, 95000, 'GBP', 24, 0, true],
        ['Product Designer', 2, 'active', 'Dubai, United Arab Emirates', true, 1, 60000, 80000, 'USD', 17, 1, true],
        ['Data Analyst', 1, 'active', 'Amsterdam, Netherlands', false, 1, 48000, 62000, 'EUR', 12, 1, true],
        ['Clinic Operations Manager', 3, 'active', 'Bengaluru, India', false, 1, 1800000, 2400000, 'INR', 9, 0, true],
        ['Frontend Developer', 2, 'active', 'Lisbon, Portugal', true, 2, 55000, 70000, 'USD', 6, 2, true],
        ['HR Business Partner', 4, 'planning', 'Toronto, Canada', false, 1, 85000, 100000, 'CAD', 3, 2, false],
        ['Finance Controller', 1, 'on_hold', 'Amsterdam, Netherlands', false, 1, 70000, 88000, 'EUR', 41, 1, false],
        ['Customer Support Lead', 0, 'completed', 'London, United Kingdom', false, 1, 38000, 46000, 'GBP', 63, 0, false],
        ['DevOps Engineer', 5, 'active', 'Berlin, Germany', false, 1, 70000, 90000, 'EUR', 20, 0, true],
        ['Marketing Manager', 1, 'active', 'Amsterdam, Netherlands', true, 1, 58000, 72000, 'EUR', 15, 1, true],
        ['Registered Nurse', 3, 'active', 'Bengaluru, India', false, 4, 600000, 900000, 'INR', 11, 2, true],
        ['Mathematics Teacher', 4, 'active', 'Toronto, Canada', false, 2, 62000, 84000, 'CAD', 8, 0, true],
    ];

    private const PEOPLE = [
        // name, position, company, years, location, track, source
        ['Amara Okafor', 'Senior Backend Engineer', 'Paylane', 8, 'London, United Kingdom', 'backend', 'Referral'],
        ['Lucas Meyer', 'Backend Engineer', 'Cargo Hub', 6, 'Berlin, Germany', 'backend', 'Career Page'],
        ['Priya Nair', 'Software Engineer', 'Lotus Systems', 7, 'Bengaluru, India', 'backend', 'Sourced via Form'],
        ['Tom Whitfield', 'PHP Developer', 'Shoply', 5, 'Manchester, United Kingdom', 'backend', 'Career Page'],
        ['Elif Demir', 'Platform Engineer', 'Bosphorus Tech', 9, 'Istanbul, Turkey', 'backend', 'GitHub'],
        ['Kenji Sato', 'Backend Developer', 'Mirai Labs', 4, 'Osaka, Japan', 'backend', 'Import'],
        ['Sofia Rossi', 'Product Designer', 'Studio Nove', 6, 'Milan, Italy', 'design', 'Referral'],
        ['Hannah Clarke', 'UX Designer', 'Tidewater', 5, 'Bristol, United Kingdom', 'design', 'Career Page'],
        ['Omar Haddad', 'Senior UI Designer', 'Cedar Apps', 8, 'Dubai, United Arab Emirates', 'design', 'Sourced via Form'],
        ['Mei Tanaka', 'Interaction Designer', 'Kumo', 4, 'Tokyo, Japan', 'design', 'Import'],
        ['Daan Visser', 'Data Analyst', 'Freshmart', 4, 'Utrecht, Netherlands', 'data', 'Career Page'],
        ['Ines Carvalho', 'BI Analyst', 'Porto Retail', 6, 'Porto, Portugal', 'data', 'Sourced via Form'],
        ['Noah Fischer', 'Junior Data Analyst', 'Rheinwerk', 2, 'Cologne, Germany', 'data', 'Career Page'],
        ['Aisha Khan', 'Data Scientist', 'Numera', 5, 'Lahore, Pakistan', 'data', 'Referral'],
        ['Rohan Kulkarni', 'Operations Manager', 'CareFirst Hospitals', 11, 'Pune, India', 'operations', 'Referral'],
        ['Meera Joshi', 'Clinic Manager', 'Sunrise Dental', 8, 'Bengaluru, India', 'operations', 'Career Page'],
        ['Arjun Menon', 'Hospital Administrator', 'Lakeside Care', 9, 'Kochi, India', 'operations', 'Import'],
        ['Chloe Martin', 'Frontend Developer', 'Pixelbay', 5, 'Lyon, France', 'frontend', 'GitHub'],
        ['Diego Fernandez', 'React Developer', 'Andes Digital', 4, 'Buenos Aires, Argentina', 'frontend', 'Career Page'],
        ['Grace Mwangi', 'Frontend Engineer', 'Savanna Soft', 6, 'Nairobi, Kenya', 'frontend', 'Referral'],
        ['Liam Murphy', 'Web Developer', 'Emerald Web', 3, 'Dublin, Ireland', 'frontend', 'Career Page'],
        ['Emily Tremblay', 'HR Manager', 'Maple Group', 10, 'Toronto, Canada', 'people', 'Sourced via Form'],
        ['Jonas Lind', 'Finance Manager', 'Nordvik', 12, 'Stockholm, Sweden', 'finance', 'Referral'],
        ['Olivia Bennett', 'Support Team Lead', 'Helpwise', 7, 'London, United Kingdom', 'support', 'Career Page'],
        ['Felix Wagner', 'DevOps Engineer', 'Nordnetz', 7, 'Hamburg, Germany', 'devops', 'Referral'],
        ['Zanele Dube', 'Cloud Engineer', 'Table Bay Cloud', 5, 'Cape Town, South Africa', 'devops', 'Career Page'],
        ['Pavel Novak', 'Site Reliability Engineer', 'Vltava Data', 9, 'Prague, Czechia', 'devops', 'GitHub'],
        ['Isabel Moreno', 'Marketing Manager', 'Sol y Mar', 8, 'Madrid, Spain', 'marketing', 'Referral'],
        ['Jack Turner', 'Content Lead', 'Inkwell Media', 5, 'Leeds, United Kingdom', 'marketing', 'Career Page'],
        ['Anna Kowalska', 'Brand Manager', 'Amber Goods', 6, 'Warsaw, Poland', 'marketing', 'Sourced via Form'],
        ['Divya Pillai', 'Registered Nurse', 'Garden City Hospital', 6, 'Bengaluru, India', 'nursing', 'Career Page'],
        ['Samuel Boateng', 'Staff Nurse', 'Coastline Health', 4, 'Accra, Ghana', 'nursing', 'Referral'],
        ['Kavya Reddy', 'Ward Nurse', 'Pearl Hospital', 3, 'Hyderabad, India', 'nursing', 'Career Page'],
        ['Michael Chen', 'Mathematics Teacher', 'Pacific Academy', 9, 'Vancouver, Canada', 'teaching', 'Career Page'],
        ['Sarah Levy', 'Physics Teacher', 'Mont Royal School', 7, 'Montreal, Canada', 'teaching', 'Referral'],
        ['Nathan Brooks', 'Assistant Teacher', 'Lakeshore School', 2, 'Toronto, Canada', 'teaching', 'Career Page'],
    ];

    private const SKILLS = [
        'backend' => ['PHP', 'Laravel', 'MySQL', 'Docker', 'AWS'],
        'frontend' => ['JavaScript', 'TypeScript', 'React', 'Vue.js'],
        'design' => ['Figma', 'JavaScript'],
        'data' => ['SQL', 'Python', 'Data Analysis'],
        'operations' => ['Project Management', 'Customer Service'],
        'people' => ['Project Management'],
        'finance' => ['Accounting', 'Data Analysis'],
        'support' => ['Customer Service', 'Project Management'],
        'devops' => ['Docker', 'Kubernetes', 'AWS', 'Python'],
        'marketing' => ['Project Management', 'Sales', 'Data Analysis'],
        'nursing' => ['Customer Service'],
        'teaching' => ['Project Management', 'Data Analysis'],
    ];

    /** Department and industry of each kind of work. */
    private const FIELD = [
        'backend' => ['Engineering', 'Software Development'], 'frontend' => ['Engineering', 'Software Development'], 'devops' => ['Infrastructure', 'Information Technology'],
        'design' => ['Product', 'Software Development'], 'data' => ['Analytics', 'Information Technology'], 'operations' => ['Operations', 'Healthcare'],
        'people' => ['Human Resources', 'Professional Services'], 'finance' => ['Finance', 'Finance'], 'support' => ['Customer Support', 'Retail'],
        'marketing' => ['Marketing', 'Marketing'], 'nursing' => ['Nursing', 'Healthcare'], 'teaching' => ['Teaching', 'Education'],
    ];

    private const STUDY = [
        'backend' => ['BSc', 'Computer Science'], 'frontend' => ['BSc', 'Web Engineering'], 'design' => ['BA', 'Graphic Design'],
        'data' => ['MSc', 'Statistics'], 'operations' => ['MBA', 'Health Management'], 'people' => ['BA', 'Human Resources'],
        'finance' => ['MSc', 'Accounting'], 'support' => ['BA', 'Communication'],
        'devops' => ['BSc', 'Computer Engineering'], 'marketing' => ['BA', 'Marketing'], 'nursing' => ['BSc', 'Nursing'], 'teaching' => ['BEd', 'Mathematics'],
    ];

    private const MATCHES = [
        // person, job, stage position (1 new .. 9), match score, dropped for
        [0, 0, 6, 94, null], [1, 0, 5, 86, null], [2, 0, 4, 88, null], [3, 0, 3, 72, null], [4, 0, 2, 81, null], [5, 0, 1, 64, null],
        [6, 1, 5, 91, null], [7, 1, 3, 78, null], [8, 1, 4, 85, null], [9, 1, 1, 66, null],
        [10, 2, 7, 90, null], [11, 2, 5, 84, null], [12, 2, 2, 58, 'Not a good fit'], [13, 2, 3, 79, null],
        [14, 3, 5, 92, null], [15, 3, 4, 83, null], [16, 3, 2, 74, null],
        [17, 4, 7, 89, null], [18, 4, 3, 77, null], [19, 4, 5, 87, null], [20, 4, 1, 61, null],
        [23, 7, 9, 93, null],
        [24, 8, 7, 92, null], [25, 8, 4, 80, null], [26, 8, 3, 86, null], [4, 8, 1, 71, null],
        [27, 9, 6, 93, null], [28, 9, 4, 76, null], [29, 9, 2, 73, null],
        [30, 10, 8, 95, null], [31, 10, 5, 84, null], [32, 10, 3, 78, null],
        [33, 11, 6, 91, null], [34, 11, 3, 75, null], [35, 11, 1, 59, null],
    ];

    private Account $account;

    /** @var array<int, User> */
    private array $team = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demo data is not for production. Run "php artisan app:install" instead.');

            return;
        }

        try {
            DB::transaction(fn () => RecordEvents::quietly(fn () => $this->fill()));
        } finally {
            Carbon::setTestNow();
            Auth::logout();
        }
    }

    private function fill(): void
    {
        $today = Carbon::now();
        $this->people();
        Auth::login($this->team[0]);
        $pipeline = app(WorkspaceInstaller::class)->defaults($this->account, $this->team[0]);

        $clients = $this->clients();
        $jobs = $this->jobs($clients, $pipeline, $today);
        $candidates = $this->candidates($today);
        $matches = $this->matches($candidates, $jobs, $today);
        Carbon::setTestNow();

        $this->contacts($clients);
        $this->activities($candidates, $clients, $today);
        $this->notes($candidates, $clients, $jobs, $today);
        $this->folders($candidates);
        $this->interviews($matches, $today);
        $this->mail($candidates, $today);
        $this->extras($clients, $jobs);
        $this->notifications($today);
    }

    private function people(): void
    {
        $this->account = Account::query()->create([
            'name' => 'Bright Path Recruiting',
            'account_type' => 'agency',
            'date_format' => 'DD/MM/YYYY',
            'timezone' => 'UTC',
            'settings' => ['onboarding' => ['completed_at' => now()->toIso8601String(), 'welcome_dismissed_at' => now()->toIso8601String()]],
        ]);
        Subscription::query()->create(['account_id' => $this->account->id, 'plan' => 'Self-hosted', 'seats' => 10, 'status' => 'active']);
        $roles = app(WorkspaceInstaller::class)->roles($this->account);

        foreach ([['Nora', 'Ellis', self::EMAIL, 'admin'], ['Marcus', 'Reid', 'marcus@openats.test', 'manager'], ['Leila', 'Farouk', 'leila@openats.test', 'recruiter'], ['Ben', 'Carter', 'ben@openats.test', 'viewer']] as [$first, $last, $email, $role]) {
            $user = User::query()->create([
                'account_id' => $this->account->id, 'name' => "{$first} {$last}", 'first_name' => $first, 'last_name' => $last,
                'email' => $email, 'password' => self::PASSWORD, 'is_active' => true,
            ]);
            $user->roles()->attach($roles[$role] ?? Role::query()->where('account_id', $this->account->id)->where('name', ucfirst($role))->first());
            $this->team[] = $user;
        }
    }

    /** @return array<int, Organization> */
    private function clients(): array
    {
        return array_map(function (array $row): Organization {
            [$name, $site, $place, $industry, $stage, $owner, $about] = $row;
            $client = Organization::query()->create([
                'account_id' => $this->account->id, 'name' => $name, 'website' => "https://{$site}", 'location' => $place,
                'industry_id' => Industry::query()->where('name', $industry)->value('id'),
                'stage_id' => OrganizationStage::query()->where('name', $stage)->value('id'),
                'status' => 'active', 'visibility' => 'public', 'owner_id' => $this->team[$owner]->id, 'created_by' => $this->team[0]->id,
                'description' => "<p>{$about}</p>",
            ]);
            $client->team()->sync([$this->team[0]->id, $this->team[$owner]->id]);

            return $client;
        }, self::CLIENTS);
    }

    /** @return array<int, Job> */
    private function jobs(array $clients, JobPipeline $pipeline, Carbon $today): array
    {
        return array_map(function (array $row) use ($clients, $pipeline, $today): Job {
            [$title, $client, $status, $place, $remote, $wanted, $min, $max, $currency, $days, $owner, $published] = $row;
            Carbon::setTestNow($today->copy()->subDays($days)->setTime(9, 30));
            $job = Job::query()->create([
                'account_id' => $this->account->id, 'position_name' => $title, 'organization_id' => $clients[$client]->id, 'pipeline_id' => $pipeline->id,
                'reference' => 'JOB'.(410200 + $days * 37), 'status' => JobStatus::from($status), 'is_published' => $published, 'location' => $place, 'is_remote' => $remote,
                'headcount' => $wanted, 'min_salary' => $min, 'max_salary' => $max, 'currency' => $currency, 'salary_frequency' => 'annually',
                'contract_type' => 'full_time', 'open_date' => now()->toDateString(), 'expected_close_date' => $today->copy()->addDays(30)->toDateString(),
                'industry_id' => $clients[$client]->industry_id,
                'description' => "<p>{$clients[$client]->name} is looking for a {$title}. You will join a small team and own your work from the first idea to the result.</p><ul><li>Plan the work with your team each week.</li><li>Agree on goals with your manager.</li><li>Help new colleagues to learn.</li></ul>",
                'requirements' => '<ul><li>Experience in a similar job.</li><li>Clear written and spoken English.</li><li>You like to solve problems together.</li></ul>',
                'package_details' => '<p>25 days of leave, health insurance and a yearly training budget.</p>',
                'owner_id' => $this->team[$owner]->id, 'created_by' => $this->team[0]->id,
            ]);
            $job->team()->syncWithoutDetaching([$this->team[0]->id, $this->team[$owner]->id]);

            return $job;
        }, self::JOBS);
    }

    /** @return array<int, Candidate> */
    private function candidates(Carbon $today): array
    {
        $tags = collect(['Top talent' => 'success', 'Can start now' => 'info', 'Relocates' => 'warning'])
            ->map(fn (string $color, string $name) => Tag::query()->create(['account_id' => $this->account->id, 'entity_type' => 'candidate', 'name' => $name, 'color' => $color]))->values();
        $list = [];

        foreach (self::PEOPLE as $i => [$name, $position, $company, $years, $place, $track, $source]) {
            Carbon::setTestNow($today->copy()->subDays(1 + intdiv((35 - $i) * 27, 35))->setTime(9 + $i % 8, ($i * 13) % 60));
            [$first, $last] = explode(' ', $name);
            [$degree, $subject] = self::STUDY[$track];
            [$department, $industry] = self::FIELD[$track];
            $candidate = Candidate::query()->create([
                'account_id' => $this->account->id, 'reference' => 'CAN'.(720100 + $i * 41), 'full_name' => $name, 'first_name' => $first, 'last_name' => $last,
                'email' => strtolower("{$first}.{$last}@example.com"), 'phone' => sprintf('+1 202 555 01%02d', $i + 10), 'location' => $place,
                'current_department' => $department, 'industry_id' => Industry::query()->where('name', $industry)->value('id'),
                'nationalities' => [trim(last(explode(',', $place)))], 'languages' => array_values(array_unique(['English', $this->language($place)])),
                'graduation_date' => $today->copy()->subYears($years + 1)->startOfYear()->addMonths(5), 'current_salary_frequency' => 'annually', 'expected_salary_frequency' => 'annually',
                'current_work_type' => 'permanent', 'expected_work_type' => 'permanent', 'current_benefits' => 'Health insurance, 25 days of leave',
                'current_position' => $position, 'current_company' => $company, 'years_of_experience' => $years,
                'current_salary' => 38000 + $years * 4500, 'expected_salary' => 44000 + $years * 5000, 'current_salary_currency' => 'USD', 'expected_salary_currency' => 'USD',
                'notice_period' => [30, 60, 0, 90][$i % 4], 'diploma' => "{$degree} {$subject}", 'university' => trim(explode(',', $place)[0]).' University', 'source' => $source,
                'gdpr_consent' => 'given', 'gdpr_consent_date' => now(), 'email_consent' => 'given',
                'owner_id' => $this->team[$i % 3]->id, 'created_by' => $this->team[$i % 3]->id,
                'description' => "<p>{$first} has {$years} years of experience and now works as {$position} at {$company}. {$first} likes teams that share knowledge.</p>",
            ]);
            $candidate->experiences()->create(['job_title' => $position, 'employer' => $company, 'location' => $place, 'start_date' => $today->copy()->subYears(max(1, intdiv($years, 2)))->startOfMonth(), 'is_current' => true, 'description' => 'Leads the daily work of the team and reports to the head of the department.']);
            $candidate->experiences()->create(['job_title' => 'Junior '.str($position)->replace(['Senior ', 'Junior '], ''), 'employer' => 'First Step Ltd', 'location' => $place, 'start_date' => $today->copy()->subYears($years)->startOfMonth(), 'end_date' => $today->copy()->subYears(max(1, intdiv($years, 2)))->startOfMonth(), 'is_current' => false, 'description' => 'First job after university.']);
            $candidate->educations()->create(['school' => trim(explode(',', $place)[0]).' University', 'degree' => $degree, 'specialization' => $subject, 'start_date' => $today->copy()->subYears($years + 4)->startOfYear(), 'end_date' => $today->copy()->subYears($years + 1)->startOfYear()]);
            $candidate->skills()->sync(Skill::query()->whereIn('name', self::SKILLS[$track])->pluck('id')->mapWithKeys(fn (int $id, int $n) => [$id => ['rating' => 5 - $n % 3]])->all());

            if ($i % 3 !== 1) {
                $candidate->tags()->attach($tags[$i % $tags->count()]->id);
            }

            if ($i < 8) {
                $this->resume($candidate);
            }

            $list[] = $candidate;
        }

        return $list;
    }

    private function language(string $place): string
    {
        return ['Germany' => 'German', 'India' => 'Hindi', 'Turkey' => 'Turkish', 'Japan' => 'Japanese', 'Italy' => 'Italian', 'United Arab Emirates' => 'Arabic', 'Netherlands' => 'Dutch', 'Portugal' => 'Portuguese', 'Pakistan' => 'Urdu', 'France' => 'French', 'Argentina' => 'Spanish', 'Kenya' => 'Swahili', 'Canada' => 'French', 'Sweden' => 'Swedish', 'Czechia' => 'Czech', 'Spain' => 'Spanish', 'Poland' => 'Polish'][trim(last(explode(',', $place)))] ?? 'English';
    }

    private function resume(Candidate $candidate): void
    {
        $path = 'attachments/candidates/demo-'.$candidate->reference.'.pdf';
        $rows = fn ($items, callable $text): string => $items->map(fn ($item) => '<p>'.e($text($item)).'</p>')->implode('');
        Storage::disk(Attachment::DISK)->put($path, Pdf::loadHTML(
            '<style>body{font-family:sans-serif;font-size:12px;color:#222}h1{font-size:24px;margin:0}h2{font-size:14px;color:#1976d2;border-bottom:1px solid #ccc;margin-top:22px}</style>'
            .'<h1>'.e($candidate->full_name).'</h1><p>'.e("{$candidate->current_position} | {$candidate->location} | {$candidate->email} | {$candidate->phone}").'</p>'
            .'<h2>Profile</h2>'.$candidate->description
            .'<h2>Work</h2>'.$rows($candidate->experiences()->get(), fn ($job) => "{$job->job_title}, {$job->employer}. {$job->description}")
            .'<h2>Education</h2>'.$rows($candidate->educations()->get(), fn ($school) => "{$school->degree} {$school->specialization}, {$school->school}")
            .'<h2>Skills</h2><p>'.e($candidate->skills()->pluck('name')->implode(', ')).'</p>'
        )->output());

        $candidate->attachments()->create([
            'account_id' => $this->account->id, 'kind' => 'resume', 'file_name' => $candidate->full_name.' - resume.pdf',
            'storage_path' => $path, 'uploaded_by' => $candidate->owner_id, 'uploaded_at' => now(),
        ]);
    }

    /** @return array<int, JobMatch> */
    private function matches(array $candidates, array $jobs, Carbon $today): array
    {
        $stages = JobPipelineStage::query()->orderBy('position')->get();
        $service = app(MatchService::class);
        $list = [];

        foreach (self::MATCHES as $n => [$person, $job, $position, $score, $dropped]) {
            $owner = $this->team[$person % 3];
            $start = $today->copy()->subDays(min(self::JOBS[$job][9] - 1, 15 + $n % 5));
            Carbon::setTestNow($start->copy()->setTime(10, 0));
            Auth::login($owner);
            $match = JobMatch::query()->create([
                'account_id' => $this->account->id, 'candidate_id' => $candidates[$person]->id, 'job_id' => $jobs[$job]->id,
                'stage_id' => $stages[0]->id, 'ai_score' => $score, 'owner_id' => $owner->id,
            ]);
            $gap = max(1, (int) floor($start->diffInDays($today, true) / max(1, $position)));

            // One step at a time, so reports on speed and conversion have something to show.
            for ($step = 2; $step <= $position; $step++) {
                Carbon::setTestNow(min($start->copy()->addDays($gap * ($step - 1))->setTime(9 + $step, 20), $today->copy()->subHours(2)));
                $service->move($match, $stages[$step - 1], $owner);
            }

            if ($match->hired_at) {
                $match->update(['start_date' => $match->hired_at->copy()->addDays(14), 'probation_end_date' => $match->hired_at->copy()->addDays(104), 'employment_status' => $position === 9 ? 'employed' : 'hired']);
            }

            if ($dropped) {
                $match->update(['is_dropped' => true, 'dropped_at' => now(), 'drop_reason_id' => DropReason::query()->where('name', $dropped)->value('id')]);
            }

            $list[] = $match;
        }

        Auth::login($this->team[0]);

        return $list;
    }

    private function contacts(array $clients): void
    {
        foreach ([['Rachel Stone', 0, 'Head of Engineering'], ['Pieter de Boer', 1, 'HR Director'], ['Yasmin Al Farsi', 2, 'Chief Product Officer'], ['Anil Rao', 3, 'Chief Operating Officer'], ['Claire Dubois', 4, 'Head of People'], ['Stefan Krause', 5, 'Managing Director']] as $n => [$name, $client, $title]) {
            Contact::query()->create([
                'account_id' => $this->account->id, 'organization_id' => $clients[$client]->id, 'full_name' => $name, 'display_name' => $name,
                'email' => str($name)->lower()->replace(' ', '.').'@'.self::CLIENTS[$client][1], 'phone' => sprintf('+1 202 555 01%02d', 60 + $n),
                'location' => self::CLIENTS[$client][2], 'description' => "<p>{$title}</p>", 'owner_id' => $this->team[$n % 3]->id, 'created_by' => $this->team[0]->id,
            ]);
        }
    }

    private function activities(array $candidates, array $clients, Carbon $today): void
    {
        foreach ([
            // title, type, days from today, hour, minutes, priority, about, status
            ['Interview: Amara Okafor and Harbor Bank', 'interview', 1, 10, 60, 'high', $candidates[0], 'open'],
            ['Portfolio review with Sofia Rossi', 'interview', 1, 14, 45, 'high', $candidates[6], 'open'],
            ['Weekly call with Greenfield Foods', 'call', 2, 11, 30, 'medium', $clients[1], 'open'],
            ['Send offer letter to Daan Visser', 'task', 0, 23, 15, 'high', $candidates[10], 'open'],
            ['Meet the Medilink team', 'meeting', 3, 15, 60, 'medium', $clients[3], 'open'],
            ['Second interview: Grace Mwangi', 'interview', 4, 9, 45, 'medium', $candidates[19], 'open'],
            ['Check references for Rohan Kulkarni', 'task', 5, 16, 30, 'low', $candidates[14], 'open'],
            ['Plan career fair stand', 'meeting', 8, 13, 60, 'low', null, 'open'],
            ['Call Volt Energy about new jobs', 'call', -1, 11, 20, 'medium', $clients[5], 'open'],
            ['First call with Lucas Meyer', 'call', -6, 10, 30, 'medium', $candidates[1], 'done'],
            ['Kick-off with Skyline Travel', 'meeting', -14, 14, 60, 'high', $clients[2], 'done'],
            ['Interview: Felix Wagner and Volt Energy', 'interview', -9, 10, 60, 'high', $candidates[24], 'done'],
            ['Interview: Divya Pillai and Medilink', 'interview', -7, 15, 45, 'high', $candidates[30], 'done'],
            ['Interview: Michael Chen and Brightway', 'interview', -4, 13, 45, 'medium', $candidates[33], 'done'],
            ['Interview: Isabel Moreno and Greenfield', 'interview', -3, 11, 60, 'high', $candidates[27], 'done'],
        ] as $n => [$title, $type, $days, $hour, $minutes, $priority, $about, $status]) {
            $activity = Activity::query()->create([
                'account_id' => $this->account->id, 'title' => $title, 'type' => $type, 'entity_type' => $about?->getMorphClass(), 'entity_id' => $about?->getKey(),
                'starts_at' => $today->copy()->addDays($days)->setTime($hour, 0), 'duration_minutes' => $minutes, 'priority' => $priority, 'status' => $status,
                'location' => $type === 'meeting' ? 'Meeting room 2' : null, 'created_by' => $this->team[0]->id,
            ]);
            $activity->assignees()->sync(array_unique([$this->team[0]->id, $this->team[$n % 3]->id]));
        }
    }

    private function notes(array $candidates, array $clients, array $jobs, Carbon $today): void
    {
        foreach ([
            [$candidates[0], 'Very clear answers about payment systems. Wants to lead a team next year. Notice period is one month.', 0],
            [$candidates[0], 'Rachel from Harbor Bank liked the first call. She asks for a technical interview.', 1],
            [$candidates[6], 'Strong portfolio with two travel apps. Prefers remote work.', 1],
            [$candidates[10], 'Accepted the offer by phone. The contract goes out today.', 0],
            [$clients[0], 'The client wants to see three people for each job, not more.', 0],
            [$clients[2], 'New budget from next month. Expect two more jobs.', 2],
            [$jobs[0], 'The team speaks English at work. No other language is necessary.', 0],
        ] as $n => [$about, $text, $author]) {
            Carbon::setTestNow($today->copy()->subDays(6 - $n)->setTime(11, 15));
            Note::query()->create(['account_id' => $this->account->id, 'entity_type' => $about->getMorphClass(), 'entity_id' => $about->getKey(), 'body' => $text, 'visibility' => 'team', 'created_by' => $this->team[$author]->id]);
        }

        Carbon::setTestNow();
    }

    private function folders(array $candidates): void
    {
        foreach (['Backend talent pool' => [0, 1, 2, 3, 4, 5], 'Ready for next quarter' => [7, 13, 19, 21, 22], 'Speaks Dutch or German' => [1, 10, 12]] as $name => $people) {
            $folder = Folder::query()->create(['account_id' => $this->account->id, 'name' => $name, 'owner_id' => $this->team[0]->id]);
            $folder->candidates()->sync(collect($people)->mapWithKeys(fn (int $n) => [$candidates[$n]->id => ['added_at' => now()]])->all());
            $folder->shares()->syncWithoutDetaching([$this->team[1]->id]);
        }
    }

    private function interviews(array $matches, Carbon $today): void
    {
        foreach ([[0, ['skills' => 5, 'experience' => 5, 'problem_solving' => 4, 'communication' => 5], 'strong_yes', 'Knows our kind of systems very well.'], [6, ['skills' => 5, 'experience' => 4, 'problem_solving' => 4, 'communication' => 4], 'yes', 'Good research method.']] as [$match, $ratings, $verdict, $comment]) {
            Scorecard::query()->create(['account_id' => $this->account->id, 'match_id' => $matches[$match]->id, 'user_id' => $this->team[0]->id, 'ratings' => $ratings, 'recommendation' => $verdict, 'comment' => $comment]);
        }

        Interview::query()->create([
            'account_id' => $this->account->id, 'match_id' => $matches[1]->id, 'mode' => 'written', 'created_by' => $this->team[0]->id, 'submitted_at' => $today->copy()->subDays(2),
            'questions' => ['Tell us about a system you built.', 'How do you find a slow database query?', 'Why do you want this job?'],
            'answers' => ['I built the order service at Cargo Hub. It handles 2,000 orders each hour.', 'I read the slow query log first. Then I use EXPLAIN and add an index if it helps.', 'I want to work on services that many people use each day.'],
        ]);
    }

    private function mail(array $candidates, Carbon $today): void
    {
        // No real mailbox: these messages only show what the Inbox looks like.
        $mailbox = EmailIntegration::query()->create(['user_id' => $this->team[0]->id, 'provider' => 'demo', 'email' => self::EMAIL, 'credentials_encrypted' => [], 'connected_at' => now()]);

        foreach ([
            ['inbox', 'amara.okafor@example.com', [self::EMAIL], $candidates[0], 'Re: Interview with Harbor Bank', 'Thank you. Tomorrow at 10:00 is good for me.', 3],
            ['inbox', 'rachel.stone@harborbank.example.com', [self::EMAIL], null, 'Feedback on your shortlist', 'All three people look good. We want to meet Amara first.', 20],
            ['inbox', 'sofia.rossi@example.com', [self::EMAIL], $candidates[6], 'My portfolio', 'You can find the link to my portfolio below. Tell me if you need more examples.', 28],
            ['sent', self::EMAIL, ['daan.visser@example.com'], $candidates[10], 'Your offer from Greenfield Foods', 'We are happy to send you this offer. Please read it and call me if you have questions.', 5],
            ['sent', self::EMAIL, ['lucas.meyer@example.com'], $candidates[1], 'Next step: written interview', 'Please answer three short questions before Friday.', 50],
        ] as [$folder, $from, $to, $about, $subject, $body, $hours]) {
            EmailMessage::query()->create([
                'account_id' => $this->account->id, 'integration_id' => $mailbox->id, 'folder' => $folder, 'from_email' => $from, 'to_emails' => $to, 'subject' => $subject, 'body' => "<p>{$body}</p>",
                'entity_type' => $about?->getMorphClass(), 'entity_id' => $about?->getKey(), 'sent_at' => $today->copy()->subHours($hours),
            ]);
        }
    }

    private function notifications(Carbon $today): void
    {
        // The moves above told people about themselves. Only the messages below are new.
        StoredNotification::query()->whereNull('read_at')->update(['read_at' => $today]);

        foreach ([
            ['New application', 'Divya Pillai applied for Registered Nurse.', 2, false],
            ['Candidate moved', 'Marcus Reid moved Isabel Moreno to Offered.', 5, false],
            ['You have a new activity', 'Leila Farouk added you to "Meet the Medilink team".', 22, false],
            ['Interview answers received', 'Lucas Meyer answered your questions.', 48, true],
        ] as [$title, $body, $hours, $read]) {
            $this->team[0]->notifications()->create([
                'id' => (string) Str::uuid(), 'type' => DatabaseNotification::class,
                'data' => Notification::make()->title($title)->body($body)->getDatabaseMessage(),
                'read_at' => $read ? $today : null, 'created_at' => $today->copy()->subHours($hours), 'updated_at' => $today->copy()->subHours($hours),
            ]);
        }
    }

    private function extras(array $clients, array $jobs): void
    {
        CareerPage::query()->create(['account_id' => $this->account->id, 'is_enabled' => true, 'slug' => 'bright-path', 'theme_json' => ['headline' => 'Find your next job with us', 'about' => '<p>We help good people and good companies to find each other. Choose a job and apply in two minutes.</p>', 'color' => '#1976D2']]);
        JobRequisition::query()->create(['account_id' => $this->account->id, 'position_name' => 'Security Engineer', 'organization_id' => $clients[0]->id, 'location' => 'London, United Kingdom', 'headcount' => 1, 'contract_type' => 'full_time', 'min_salary' => 80000, 'max_salary' => 98000, 'currency' => 'GBP', 'reason' => 'The team grows in spring.', 'status' => 'pending', 'requested_by' => $this->team[1]->id]);
        Automation::query()->create(['account_id' => $this->account->id, 'name' => 'Welcome each new applicant', 'trigger' => 'candidate.created', 'action' => 'task', 'settings' => ['message' => 'Call {{candidate.full_name}}', 'days' => 1], 'is_active' => true, 'created_by' => $this->team[0]->id]);
    }
}
