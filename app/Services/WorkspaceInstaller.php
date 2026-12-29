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

    /** @return array{admin: Role, manager: Role, recruiter: Role, viewer: Role} */
    public function roles(Account $account): array
    {
        $this->permissions();

        $admin = Role::query()->create(['account_id' => $account->id, 'name' => 'Admin', 'is_system' => true]);
        $manager = Role::query()->create(['account_id' => $account->id, 'name' => 'Manager']);
        $recruiter = Role::query()->create(['account_id' => $account->id, 'name' => 'Recruiter']);
        $viewer = Role::query()->create(['account_id' => $account->id, 'name' => 'Viewer']);

        $this->assignPermissionSet($manager, ['candidates', 'jobs', 'organizations', 'contacts', 'matches', 'activities', 'folders', 'email_templates', 'reports'], ['view', 'create', 'edit', 'delete', 'export', 'import']);
        $this->assignPermissionSet($recruiter, ['candidates', 'jobs', 'organizations', 'contacts', 'matches', 'activities', 'folders'], ['view', 'create', 'edit', 'export']);
        $this->assignPermissionSet($viewer, ['candidates', 'jobs', 'organizations', 'contacts', 'matches', 'activities', 'reports'], ['view']);

        return compact('admin', 'manager', 'recruiter', 'viewer');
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

    protected function permissions(): void
    {
        $entities = [
            'candidates', 'jobs', 'organizations', 'contacts', 'matches', 'activities',
            'folders', 'email_templates', 'reports', 'settings', 'administration',
        ];
        $actions = ['view', 'create', 'edit', 'delete', 'export', 'import'];

        foreach ($entities as $entity) {
            foreach ($actions as $action) {
                Permission::query()->firstOrCreate(
                    ['code' => "{$entity}.{$action}"],
                    ['description' => ucfirst($action).' '.str_replace('_', ' ', $entity)],
                );
            }
        }
    }

    protected function assignPermissionSet(Role $role, array $entities, array $actions): void
    {
        $codes = [];

        foreach ($entities as $entity) {
            foreach ($actions as $action) {
                $codes[] = "{$entity}.{$action}";
            }
        }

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
