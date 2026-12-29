<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use App\Support\Terminology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
    }

    public function test_main_pages_load(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            '/dashboard',
            '/clients',
            '/jobs',
            '/candidates',
            '/matches',
            '/employees',
            '/advanced-search/candidates',
            '/inbox',
            '/contacts',
            '/activities',
            '/sourcing', '/sourcing/web', '/sourcing/github', '/administration/services', '/administration/features', '/administration/integrations', '/inbox', '/copilot', '/job-requisitions', '/settings/integrations', '/administration/data-imports', '/administration/logs', '/administration/audit-logs', '/administration/job-boards', '/administration/career-page', '/administration/subscription', '/administration/automations', '/administration/organization-stages',
            '/administration/support',
            '/administration/features',
            '/administration/resumes/general',
            '/administration/resumes/branded',
            '/administration/resumes/new-custom-resume',
            '/administration/gdpr',
            '/administration/archive-data',
            '/administration/archive/candidates',
            '/administration/archive/jobs',
            '/administration/archive/organizations',
            '/administration/archive/contacts',

            '/administration/customization',
            '/administration/customization/dashboard',
            '/administration/customization/candidates',
            '/administration/customization/jobs',
            '/administration/customization/organizations',
            '/administration/customization/contacts-and-guests',
            '/administration/customization/matches',
            '/administration/customization/candidates/creation-form',
            '/administration/customization/jobs/creation-form',
            '/administration/customization/organizations/creation-form',
            '/administration/customization/contacts-and-guests/creation-form',
            '/administration/customization/organizations/name',
            '/administration/customization/organizations/visibility',
            '/administration/customization/contacts-and-guests/guests-default-information-visibility',
            '/administration/customization/dashboard/widgets',
            '/administration/custom-fields?tableFilters[entity_type][value]=job',

            '/administration/guests',
            '/profile',
            '/settings/preferences',
            '/settings/notifications',
            '/settings/email-settings',
            '/settings',
            '/folders',
            '/jobs/board',
            '/reports',
            '/reports/candidates',
            '/reports/hiring-performance',
            '/reports/jobs',
            '/reports/leaderboard',
            '/administration',
            '/administration/account',
            '/administration/ai',
            '/administration/manage-account',
            '/administration/users',
            '/administration/roles',
            '/administration/groups',
            '/administration/tags',
            '/administration/skills',
            '/administration/drop-reasons',
            '/administration/industries',
            '/administration/email-templates',
            '/administration/custom-fields',
            '/administration/pipelines',
            '/administration/job-templates',
            '/administration/data-imports',
            '/administration/audit-logs',
            '/administration/integrations',
            '/administration/job-boards',
            '/administration/subscription',
            '/administration/career-page',
        ] as $url) {
            $response = $this->get($url);
            $this->assertTrue($response->isSuccessful(), "Failed loading {$url}: HTTP ".$response->getStatusCode());
        }

        if (Terminology::isAgency()) {
            $this->get('/clients/board')->assertSuccessful();
            $this->get('/reports/sales')->assertSuccessful();
        } else {
            $this->get('/clients/board')->assertForbidden();
            $this->get('/reports/sales')->assertNotFound();
        }
    }

    public function test_record_pages_load(): void
    {
        $this->actingAs($this->admin);

        $org = Organization::query()->firstOrFail();
        $job = Job::query()->firstOrFail();
        $candidate = Candidate::query()->firstOrFail();

        $this->get('/clients/'.$org->id)->assertSuccessful();
        $this->get('/jobs/'.$job->id)->assertSuccessful();
        $this->get('/jobs/'.$job->id.'/board')->assertSuccessful();
        $this->get('/candidates/'.$candidate->id)->assertSuccessful();
        $this->get('/clients/create')->assertSuccessful();
        $this->get('/jobs/create')->assertSuccessful();
        $this->get('/candidates/create')->assertSuccessful();
        $this->get('/clients/'.$org->id.'/edit')->assertSuccessful();
        $this->get('/jobs/'.$job->id.'/edit')->assertSuccessful();
        $this->get('/candidates/'.$candidate->id.'/edit')->assertSuccessful();
        $this->get('/folders')->assertSuccessful();
    }
}
