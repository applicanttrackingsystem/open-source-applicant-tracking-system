<?php

namespace Database\Seeders;

use App\Enums\JobStatus;
use App\Models\Account;
use App\Models\AccountTerminology;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPipeline;
use App\Models\JobPipelineStage;
use App\Models\Note;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MatchService;
use App\Services\WorkspaceInstaller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The demo admin has a published password, so it must never reach a live server.
        if (app()->isProduction()) {
            $this->command?->error('Demo data is not for production. Run "php artisan app:install" instead.');

            return;
        }

        $account = Account::query()->create([
            'name' => 'Demo Account',
            'account_type' => 'agency',
            'date_format' => 'DD/MM/YYYY',
            'timezone' => 'Asia/Kolkata',
            'trial_ends_at' => now()->addDays(14),
            // The demo workspace is already set up, so it opens straight on the dashboard.
            'settings' => ['onboarding' => ['completed_at' => now()->toIso8601String(), 'welcome_dismissed_at' => now()->toIso8601String()]],
        ]);

        AccountTerminology::query()->insert([
            ['account_id' => $account->id, 'term_key' => 'organization', 'singular' => 'Client', 'plural' => 'Clients'],
            ['account_id' => $account->id, 'term_key' => 'placement', 'singular' => 'Placement', 'plural' => 'Placements'],
        ]);

        Subscription::query()->create([
            'account_id' => $account->id,
            'plan' => 'Trial',
            'seats' => 5,
            'status' => 'trial',
            'current_period_end' => now()->addDays(14),
        ]);

        $installer = app(WorkspaceInstaller::class);
        $adminRole = $installer->roles($account)['admin'];

        $admin = User::query()->create([
            'account_id' => $account->id,
            'name' => 'Admin User',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@openats.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->roles()->attach($adminRole);

        Auth::login($admin);

        $pipeline = $installer->defaults($account, $admin);

        $this->seedDemoData($account, $pipeline, $admin);

        Auth::logout();
    }

    protected function seedDemoData(Account $account, JobPipeline $pipeline, User $admin): void
    {
        $clientStage = OrganizationStage::query()->where('name', 'Signed')->first();
        $clientA = Organization::query()->create([
            'account_id' => $account->id,
            'name' => 'Acme Corporation',
            'website' => 'https://acme.example.com',
            'location' => 'Mumbai, India',
            'industry_id' => Industry::query()->where('name', 'Software Development')->value('id'),
            'stage_id' => $clientStage?->id,
            'status' => 'active',
            'visibility' => 'public',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
            'description' => '<p>Enterprise software client.</p>',
        ]);
        $clientB = Organization::query()->create([
            'account_id' => $account->id,
            'name' => 'Nova Fintech',
            'website' => 'https://novafintech.example.com',
            'location' => 'Bengaluru, India',
            'industry_id' => Industry::query()->where('name', 'Finance')->value('id'),
            'stage_id' => OrganizationStage::query()->where('name', 'Engaged')->value('id'),
            'status' => 'active',
            'visibility' => 'public',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $stages = JobPipelineStage::query()->orderBy('position')->get();

        $jobA = Job::query()->create([
            'account_id' => $account->id,
            'reference' => 'JOB'.random_int(100000, 999999),
            'position_name' => 'Senior Backend Engineer',
            'organization_id' => $clientA->id,
            'pipeline_id' => $pipeline->id,
            'status' => JobStatus::Active,
            'is_published' => true,
            'location' => 'Mumbai, India',
            'headcount' => 2,
            'min_salary' => 1800000,
            'max_salary' => 2600000,
            'currency' => 'INR',
            'salary_frequency' => 'annually',
            'contract_type' => 'full_time',
            'open_date' => now()->subDays(20)->toDateString(),
            'description' => '<p>Build and scale our platform services.</p>',
            'requirements' => '<p>5+ years of PHP/Laravel experience.</p>',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $jobB = Job::query()->create([
            'account_id' => $account->id,
            'reference' => 'JOB'.random_int(100000, 999999),
            'position_name' => 'Product Designer',
            'organization_id' => $clientB->id,
            'pipeline_id' => $pipeline->id,
            'status' => JobStatus::Active,
            'location' => 'Remote',
            'is_remote' => true,
            'headcount' => 1,
            'min_salary' => 90000,
            'max_salary' => 120000,
            'currency' => 'USD',
            'salary_frequency' => 'annually',
            'contract_type' => 'full_time',
            'open_date' => now()->subDays(10)->toDateString(),
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $people = [
            ['Ananya Iyer', 'ananya.iyer@example.com', 'Product Designer', 'Designly', 6, 'Bengaluru, India'],
            ['Rahul Verma', 'rahul.verma@example.com', 'Backend Engineer', 'CodeWorks', 7, 'Pune, India'],
            ['Priya Sharma', 'priya.sharma@example.com', 'Engineering Manager', 'ScaleUp', 9, 'Mumbai, India'],
            ['Daniel Okafor', 'daniel.okafor@example.com', 'Frontend Developer', 'Webify', 4, 'Lagos, Nigeria'],
            ['Mei Lin', 'mei.lin@example.com', 'Product Manager', 'FinEdge', 5, 'Singapore'],
            ['Carlos Mendes', 'carlos.mendes@example.com', 'Data Analyst', 'Insight Co', 3, 'Lisbon, Portugal'],
        ];

        $candidates = [];
        foreach ($people as [$name, $email, $position, $company, $years, $location]) {
            $candidates[] = Candidate::query()->create([
                'account_id' => $account->id,
                'reference' => 'CAN'.random_int(100000, 999999),
                'full_name' => $name,
                'email' => $email,
                'phone' => '+91 90000 '.random_int(10000, 99999),
                'location' => $location,
                'current_position' => $position,
                'current_company' => $company,
                'years_of_experience' => $years,
                'source' => 'Sourced via Form',
                'owner_id' => $admin->id,
                'created_by' => $admin->id,
                'gdpr_consent' => 'given',
                'email_consent' => 'given',
            ]);
        }

        $matches = [
            [$candidates[1], $jobA, 3, 82],
            [$candidates[2], $jobA, 4, 91],
            [$candidates[3], $jobA, 1, 64],
            [$candidates[0], $jobB, 6, 88],
            [$candidates[4], $jobB, 7, 73],
        ];

        foreach ($matches as [$candidate, $job, $stagePosition, $score]) {
            $stage = $stages->firstWhere('position', $stagePosition) ?? $stages->first();
            $match = JobMatch::query()->create([
                'account_id' => $account->id,
                'candidate_id' => $candidate->id,
                'job_id' => $job->id,
                'stage_id' => $stage->id,
                'ai_score' => $score,
                'owner_id' => $admin->id,
                'hired_at' => $stage->isPlaced() ? now()->subDays(2) : null,
                'employment_status' => $stage->isPlaced() ? 'hired' : null,
            ]);

            app(MatchService::class)->move($match, $stage, $admin);
        }

        $contact = Contact::query()->create([
            'account_id' => $account->id,
            'organization_id' => $clientA->id,
            'full_name' => 'Jane Doe',
            'display_name' => 'Jane Doe',
            'email' => 'jane.doe@acme.example.com',
            'phone' => '+91 90000 11111',
            'location' => 'Mumbai, India',
            'owner_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        Activity::query()->create([
            'account_id' => $account->id,
            'title' => 'Interview with Ananya Iyer',
            'type' => 'interview',
            'entity_type' => 'candidate',
            'entity_id' => $candidates[0]->id,
            'starts_at' => now()->addDays(1)->setTime(11, 0),
            'duration_minutes' => 45,
            'priority' => 'high',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        Activity::query()->create([
            'account_id' => $account->id,
            'title' => 'Call with Acme hiring manager',
            'type' => 'call',
            'entity_type' => 'organization',
            'entity_id' => $clientA->id,
            'starts_at' => now()->addDays(2)->setTime(15, 0),
            'duration_minutes' => 30,
            'priority' => 'medium',
            'status' => 'open',
            'created_by' => $admin->id,
        ]);

        Note::query()->create([
            'account_id' => $account->id,
            'entity_type' => 'candidate',
            'entity_id' => $candidates[0]->id,
            'body' => 'Strong portfolio, good culture fit. Give an update on the visa process.',
            'visibility' => 'team',
            'created_by' => $admin->id,
        ]);

        $integration = EmailIntegration::query()->create([
            'user_id' => $admin->id,
            'provider' => 'demo',
            'email' => 'recruiting@example.test',
            'credentials_encrypted' => ['demo' => true],
        ]);

        EmailMessage::query()->create([
            'account_id' => $account->id,
            'integration_id' => $integration->id,
            'folder' => 'inbox',
            'from_email' => 'jane.doe@acme.example.com',
            'to_emails' => [$integration->email],
            'subject' => 'Feedback on the shortlisted candidate',
            'body' => '<p>Can you share the next steps for the shortlisted profile?</p>',
            'sent_at' => now()->subHours(3),
        ]);

        Note::query()->create([
            'account_id' => $account->id,
            'entity_type' => 'organization',
            'entity_id' => $clientA->id,
            'body' => 'Key account. Quarterly check-in scheduled.',
            'visibility' => 'public',
            'created_by' => $admin->id,
        ]);
    }
}
