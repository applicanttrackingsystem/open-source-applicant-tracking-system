<?php

namespace App\Services;

use App\Models\Account;
use App\Models\DropReason;
use App\Models\EmailTemplate;
use App\Models\Industry;
use App\Models\JobPipeline;
use App\Models\JobPipelineStage;
use App\Models\OrganizationStage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** What every new workspace needs, with or without demo records. */
class WorkspaceInstaller
{
    /** A new account with its first administrator. */
    public function install(string $company, string $type, string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($company, $type, $name, $email, $password): User {
            $account = Account::query()->create(['name' => $company, 'account_type' => $type]);

            $admin = User::query()->create([
                'account_id' => $account->id,
                'name' => $name,
                'first_name' => str($name)->before(' ')->toString(),
                'last_name' => str($name)->contains(' ') ? str($name)->after(' ')->toString() : '',
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
            $admin->roles()->attach($this->roles($account)['admin']);

            Auth::login($admin);
            $this->defaults($account, $admin);
            Auth::logout();

            return $admin;
        });
    }

    /** @return array{admin: Role, manager: Role, recruiter: Role, viewer: Role, consultant: Role, accountManager: Role, hiringManager: Role, coordinator: Role} */
    public function roles(Account $account): array
    {
        $this->permissions();

        // Admin is a system role with no permission rows: App\Models\User::isAdmin() short-circuits every check.
        $admin = Role::query()->create(['account_id' => $account->id, 'name' => 'Admin', 'is_system' => true]);

        $created = [];
        foreach ($this->defaultRolePermissions() as $name => $map) {
            $role = Role::query()->create(['account_id' => $account->id, 'name' => $name, 'is_system' => false]);
            $this->grant($role, $map);
            $created[$name] = $role;
        }

        return [
            'admin' => $admin,
            'manager' => $created['Manager'],
            'recruiter' => $created['Recruiter'],
            'viewer' => $created['Viewer'],
            'consultant' => $created['Consultant'],
            'accountManager' => $created['Account Manager'],
            'hiringManager' => $created['Hiring Manager'],
            'coordinator' => $created['Coordinator'],
        ];
    }

    /**
     * Add any missing permissions and roles to an existing account and resync each default
     * role to its intended permission set — idempotent, and it drops and reattaches nothing else.
     * Custom roles the account created, and every user-to-role assignment, are left untouched.
     */
    public function syncDefaultRoles(Account $account): void
    {
        $this->permissions();

        Role::query()->firstOrCreate(
            ['account_id' => $account->id, 'name' => 'Admin'],
            ['is_system' => true],
        );

        foreach ($this->defaultRolePermissions() as $name => $map) {
            $role = Role::query()->firstOrCreate(['account_id' => $account->id, 'name' => $name]);
            $this->grant($role, $map);
        }
    }

    /**
     * The intended permission map (entity => actions) for every default role except Admin.
     * Shared by install (roles()) and backfill (syncDefaultRoles()) so the two never drift.
     *
     * @return array<string, array<string, array<string>>>
     */
    public function defaultRolePermissions(): array
    {
        return [
            // Manager: full operator across all modules, minus system settings and Administration.
            'Manager' => Arr::except($this->matrix(), ['settings', 'administration']),

            // Consultant: works jobs and candidates; may not create clients or touch Administration.
            'Consultant' => [
                'organizations' => ['view'],
                'contacts' => ['view', 'create', 'edit'],
                'jobs' => ['view', 'create', 'edit', 'export', 'publish'],
                'candidates' => ['view', 'create', 'edit', 'export'],
                'matches' => ['view', 'create', 'edit', 'export'],
                'activities' => ['view', 'create', 'edit'],
                'folders' => ['view', 'create', 'edit'],
                'sourcing' => ['view', 'create'],
                'inbox' => ['view', 'send'],
                'scorecards' => ['view', 'create', 'edit'],
                'interviews' => ['view', 'create', 'edit'],
                'placements' => ['view'],
                'job_requisitions' => ['view', 'create', 'edit'],
            ],

            // Recruiter: create, edit and export, but no deletion, ownership transfer or client archiving.
            'Recruiter' => [
                'candidates' => ['view', 'create', 'edit', 'export'],
                'jobs' => ['view', 'create', 'edit', 'export', 'publish'],
                'organizations' => ['view', 'create', 'edit', 'export'],
                'contacts' => ['view', 'create', 'edit', 'export'],
                'matches' => ['view', 'create', 'edit', 'export'],
                'activities' => ['view', 'create', 'edit', 'export'],
                'folders' => ['view', 'create', 'edit', 'export'],
                'placements' => ['view'],
                'job_requisitions' => ['view', 'create', 'edit'],
                'referrals' => ['view', 'create', 'edit'],
                'vendors' => ['view'],
                'sourcing' => ['view', 'create'],
                'inbox' => ['view', 'send'],
                'scorecards' => ['view', 'create', 'edit'],
                'interviews' => ['view', 'create', 'edit'],
            ],

            // Viewer: read-only across every module.
            'Viewer' => [
                'candidates' => ['view'], 'jobs' => ['view'], 'organizations' => ['view'], 'contacts' => ['view'],
                'matches' => ['view'], 'activities' => ['view'], 'reports' => ['view'], 'placements' => ['view'],
                'job_requisitions' => ['view'], 'referrals' => ['view'], 'vendors' => ['view'],
                'scorecards' => ['view'], 'interviews' => ['view'],
            ],

            // Account Manager (agency): owns clients and the commercial side; full on orgs, jobs, vendors, referrals.
            'Account Manager' => [
                'organizations' => ['view', 'create', 'edit', 'export', 'archive', 'transfer'],
                'contacts' => ['view', 'create', 'edit', 'export'],
                'jobs' => ['view', 'create', 'edit', 'export', 'publish', 'transfer'],
                'candidates' => ['view', 'create', 'edit', 'export'],
                'matches' => ['view', 'create', 'edit', 'export'],
                'activities' => ['view', 'create', 'edit', 'export'],
                'folders' => ['view', 'create', 'edit'],
                'reports' => ['view', 'export'],
                'vendors' => ['view', 'create', 'edit'],
                'referrals' => ['view', 'create', 'edit'],
                'placements' => ['view', 'edit', 'export'],
                'job_requisitions' => ['view', 'create', 'edit', 'approve'],
                'inbox' => ['view', 'send'],
                'scorecards' => ['view', 'create', 'edit'],
                'interviews' => ['view', 'create', 'edit'],
            ],

            // Hiring Manager: reviews and moves candidates on their jobs; no record deletion or client access.
            'Hiring Manager' => [
                'jobs' => ['view'], 'candidates' => ['view'], 'matches' => ['view', 'edit'],
                'activities' => ['view', 'create'], 'reports' => ['view'],
                'scorecards' => ['view', 'create'], 'interviews' => ['view', 'create'],
                'job_requisitions' => ['view', 'create'],
            ],

            // Coordinator: schedules interviews and moves candidates; no client, deletion or publishing rights.
            'Coordinator' => [
                'candidates' => ['view', 'edit'], 'jobs' => ['view'], 'matches' => ['view', 'edit'],
                'activities' => ['view', 'create', 'edit'], 'folders' => ['view'],
                'interviews' => ['view', 'create', 'edit'], 'scorecards' => ['view'], 'inbox' => ['view', 'send'],
            ],
        ];
    }

    /** Pipeline, stages, reasons, industries, skills and email templates. Needs the admin signed in. */
    public function defaults(Account $account, User $admin): JobPipeline
    {
        // A company submits candidates to its own hiring manager, not to a client.
        $other = $account->account_type === 'company' ? 'Manager' : 'Client';

        $pipeline = JobPipeline::query()->create(['account_id' => $account->id, 'name' => 'Default', 'is_default' => true]);

        $stages = [
            ['New Candidates', 'none'],
            ['Interested', 'none'],
            ['Shortlisted', 'none'],
            ["{$other} Submission", 'submitted'],
            ["{$other} Interview", 'interview'],
            ['Offered', 'offer'],
            ['Hired', 'placed'],
            ['Started', 'placed'],
            ['Probation Passed', 'placed'],
        ];

        foreach ($stages as $index => [$name, $key]) {
            JobPipelineStage::query()->create([
                'pipeline_id' => $pipeline->id,
                'name' => $name,
                'position' => $index + 1,
                'key_stage' => $key,
            ]);
        }

        foreach (['Prospect', 'Lead', 'Engaged', 'Negotiation', 'Signed'] as $index => $name) {
            OrganizationStage::query()->create(['account_id' => $account->id, 'name' => $name, 'position' => $index + 1]);
        }

        $dropReasons = [
            'Candidate not interested', 'Salary expectations too high', 'Position filled', 'Not a good fit',
            'Failed '.mb_strtolower($other).' interview', 'Failed technical assessment', 'Offer declined', 'Candidate withdrew',
            "{$other} rejected profile", 'Duplicate candidate', 'No response from candidate', 'Position put on hold',
            'Position cancelled', 'Candidate accepted another offer',
        ];
        foreach ($dropReasons as $reason) {
            DropReason::query()->create(['account_id' => $account->id, 'name' => $reason]);
        }

        foreach ([
            'Information Technology', 'Software Development', 'Finance', 'Healthcare', 'Retail', 'Manufacturing',
            'Education', 'Real Estate', 'Hospitality', 'Marketing', 'Logistics', 'Construction', 'Energy',
            'Media', 'Professional Services',
        ] as $industry) {
            Industry::query()->create(['account_id' => $account->id, 'name' => $industry]);
        }

        foreach ([
            'PHP', 'Laravel', 'JavaScript', 'React', 'Vue.js', 'Python', 'Java', 'SQL', 'MySQL', 'AWS',
            'Docker', 'Kubernetes', 'Project Management', 'Sales', 'Customer Service', 'Accounting',
            'Data Analysis', 'Figma', 'Node.js', 'TypeScript',
        ] as $skill) {
            Skill::query()->create(['account_id' => $account->id, 'name' => $skill]);
        }

        $this->templates($account, $admin, $other);

        return $pipeline;
    }

    /**
     * The whole permission catalogue: every module an account has, and the actions it supports.
     * Roles are assembled from subsets of this map, and every code here is created by permissions().
     *
     * @return array<string, array<string>>
     */
    public function matrix(): array
    {
        return [
            'candidates' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'jobs' => ['view', 'create', 'edit', 'delete', 'export', 'import', 'publish', 'transfer'],
            'organizations' => ['view', 'create', 'edit', 'delete', 'export', 'import', 'archive', 'transfer'],
            'contacts' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'matches' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'activities' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'folders' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'email_templates' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'reports' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'settings' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'administration' => ['view', 'create', 'edit', 'delete', 'export', 'import'],
            'placements' => ['view', 'edit', 'export'],
            'job_requisitions' => ['view', 'create', 'edit', 'delete', 'approve'],
            'referrals' => ['view', 'create', 'edit', 'delete'],
            'vendors' => ['view', 'create', 'edit', 'delete'],
            'sourcing' => ['view', 'create'],
            'inbox' => ['view', 'send'],
            'scorecards' => ['view', 'create', 'edit', 'delete'],
            'interviews' => ['view', 'create', 'edit', 'delete'],
        ];
    }

    protected function permissions(): void
    {
        foreach ($this->matrix() as $entity => $actions) {
            foreach ($actions as $action) {
                Permission::query()->firstOrCreate(
                    ['code' => "{$entity}.{$action}"],
                    ['description' => ucfirst($action).' '.str_replace('_', ' ', $entity)],
                );
            }
        }
    }

    /**
     * Grant a role exactly the codes in an entity => actions map, replacing whatever it had.
     *
     * @param  array<string, array<string>>  $map
     */
    protected function grant(Role $role, array $map): void
    {
        $this->syncCodes($role, $this->codes($map));
    }

    /**
     * Flatten an entity => actions map to "entity.action" codes.
     *
     * @param  array<string, array<string>>  $map
     * @return array<string>
     */
    protected function codes(array $map): array
    {
        $codes = [];

        foreach ($map as $entity => $actions) {
            foreach ($actions as $action) {
                $codes[] = "{$entity}.{$action}";
            }
        }

        return $codes;
    }

    /** @param array<string> $codes */
    protected function syncCodes(Role $role, array $codes): void
    {
        $role->permissions()->sync(Permission::query()->whereIn('code', $codes)->pluck('id'));
    }

    protected function templates(Account $account, User $admin, string $other): void
    {
        $templates = [
            ['Application received', 'Thanks for applying to {{job.position_name}}', '<p>Hi {{candidate.first_name}},</p><p>Thank you for applying to <strong>{{job.position_name}}</strong>. We will be in touch shortly.</p>'],
            ['Interview invitation', 'Interview invitation - {{job.position_name}}', '<p>Hi {{candidate.first_name}},</p><p>We would like to invite you to an interview for {{job.position_name}}.</p>'],
            ['Offer letter', 'Your offer for {{job.position_name}}', '<p>Hi {{candidate.first_name}},</p><p>We are delighted to offer you the role of {{job.position_name}}.</p>'],
            ['Rejection', 'Update on your application', '<p>Hi {{candidate.first_name}},</p><p>Thank you for your interest. Unfortunately we will not be progressing your application.</p>'],
            ['Follow-up', 'Following up on {{job.position_name}}', '<p>Hi {{candidate.first_name}},</p><p>Just following up on our conversation about {{job.position_name}}.</p>'],
            ['Reference check', 'Reference check for {{candidate.full_name}}', '<p>Hello,</p><p>Could you provide a reference for {{candidate.full_name}}?</p>'],
            ['Candidate outreach', 'A role that may interest you', '<p>Hi {{candidate.first_name}},</p><p>I came across your profile and think {{job.position_name}} could be a great fit.</p>'],
            ["{$other} submission", 'Candidate submission - {{candidate.full_name}}', '<p>Hi {{contact.full_name}},</p><p>Please find attached the profile of {{candidate.full_name}} for {{job.position_name}}.</p>'],
            ['Salary discussion', 'Discussing compensation', '<p>Hi {{candidate.first_name}},</p><p>Let us discuss the compensation for {{job.position_name}}.</p>'],
        ];

        foreach ($templates as [$name, $subject, $body]) {
            EmailTemplate::query()->create([
                'account_id' => $account->id,
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'is_shared' => true,
                'created_by' => $admin->id,
            ]);
        }
    }
}
