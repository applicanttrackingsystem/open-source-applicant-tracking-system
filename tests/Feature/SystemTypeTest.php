<?php

namespace Tests\Feature;

use App\Filament\Pages\Administration\AccountSettings;
use App\Filament\Resources\Placements\Pages\ListPlacements;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use App\Support\Terminology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A company hires for its own departments, so it must never read agency words. */
class SystemTypeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function change(string $type): void
    {
        Livewire::test(AccountSettings::class)->set('data.account_type', $type)->call('save')->assertHasNoErrors();
        $this->admin->unsetRelation('account');
        $this->actingAs($this->admin->fresh());
    }

    public function test_words_follow_the_system_type_at_once(): void
    {
        $this->assertSame(['Client', 'Placements', 'Placed'], [Terminology::organization(), Terminology::placements(), Terminology::placedWord()]);
        $this->change('company');
        $this->assertSame(['Department', 'Employees', 'Hired'], [Terminology::organization(), Terminology::placements(), Terminology::placedWord()]);
        $this->assertSame('Departments, employee ratio, hire', Terminology::text(':Clients, :placement ratio, :hire'));
        $this->change('agency');
        $this->assertSame('Client', Terminology::organization());
    }

    /** Visible words only: addresses, scripts and attributes may keep "client". */
    private function words(string $url): string
    {
        $html = $this->get($url)->assertSuccessful()->getContent();
        $text = strip_tags((string) preg_replace('~<(script|style|svg)\b.*?</\1>~is', ' ', $html));

        // Pipeline stage names are the account's own data and are left as typed.
        return str_replace(['Client Submission', 'Client Interview'], '', html_entity_decode($text));
    }

    public function test_company_pages_show_no_agency_words(): void
    {
        $this->change('company');
        Organization::query()->update(['description' => null]);
        $org = Organization::query()->firstOrFail();
        $job = Job::query()->firstOrFail();
        $urls = [
            '/dashboard', '/clients', '/clients/create', "/clients/{$org->id}", "/clients/{$org->id}/edit", '/jobs', '/jobs/create', "/jobs/{$job->id}", '/candidates',
            '/candidates/'.Candidate::query()->value('id'), '/matches', '/employees', '/contacts', '/activities', '/inbox', '/copilot', '/settings', '/settings/integrations',
            '/reports', '/reports/candidates', '/reports/hiring-performance', '/reports/jobs', '/reports/leaderboard', '/administration', '/administration/support',
            '/administration/customization', '/administration/customization/organizations', '/administration/customization/organizations/visibility',
            '/administration/data-imports', '/administration/tags', '/administration/custom-fields', '/administration/logs', '/administration/features',
        ];
        $found = [];

        foreach ($urls as $url) {
            if (preg_match_all('/.{0,40}\b(clients?|placements?|placed)\b.{0,40}/i', preg_replace('/\s+/', ' ', $this->words($url)), $hits)) {
                $found[$url] = array_slice(array_unique($hits[0]), 0, 4);
            }
        }

        $this->assertSame([], $found);
        $this->assertStringContainsString('Departments', $this->words('/clients'));
        $this->assertStringContainsString('Employees', $this->words('/employees'));
        $this->get('/reports/sales')->assertNotFound();
        $this->get('/clients/board')->assertForbidden();
    }

    public function test_agency_keeps_its_words(): void
    {
        $this->assertStringContainsString('Clients', $this->words('/clients'));
        $this->assertStringContainsString('Placements', $this->words('/employees'));
        $this->get('/reports/sales')->assertSuccessful();
        $this->get('/clients/board')->assertSuccessful();
    }

    public function test_employee_columns_follow_the_system_type(): void
    {
        $shown = function (): array {
            $table = Livewire::test(ListPlacements::class)->instance()->getTable();

            return array_values(array_filter(
                ['job.position_name', 'employment_status', 'candidate.current_position', 'candidate.current_salary'],
                fn (string $name): bool => ! $table->getColumn($name)->isToggledHidden(),
            ));
        };

        $this->assertSame(['job.position_name', 'employment_status'], $shown());
        $this->change('company');
        $this->assertSame(['candidate.current_position', 'candidate.current_salary'], $shown());
    }
}
