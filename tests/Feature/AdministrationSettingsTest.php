<?php

namespace Tests\Feature;

use App\Filament\Pages\Administration\AccountSettings;
use App\Filament\Pages\Administration as AdministrationPage;
use App\Filament\Pages\Reports\ReportsHub;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
    }

    public function test_administration_pages_are_available_to_signed_in_users(): void
    {
        $this->actingAs($this->admin);

        $this->assertSame('Setup & Insights', AdministrationPage::getNavigationGroup());
        $this->assertSame('Setup & Insights', ReportsHub::getNavigationGroup());
        $this->get('/dashboard')
            ->assertSuccessful()
            ->assertSeeText('Setup & Insights')
            ->assertSee('/administration', false);
        $this->get('/administration')
            ->assertSuccessful()
            ->assertSeeText('People & Access')
            ->assertSeeText('Account details')
            ->assertSeeText('Workspace Setup')
            ->assertSee('/administration/account', false)
            ->assertSee('/administration/users', false)
            ->assertSee('/administration/manage-account', false);
        $this->get('/administration/manage-account')
            ->assertSuccessful()
            ->assertSeeText('Roles & permissions')
            ->assertSeeText('Users: 1')
            ->assertSeeText('Roles: 8')
            ->assertSeeText('Open account details')
            ->assertSee('/administration/account', false);
        $this->get('/administration/account')->assertSuccessful()->assertSee('Two-factor authentication');
    }

    public function test_account_settings_save_profile_and_language(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AccountSettings::class)
            ->set('data.name', 'Northstar Talent')
            ->set('data.account_type', 'company')
            ->set('data.locale', 'fr')
            ->set('twoFactorEnabled', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('twoFactorEnabled', true);

        $this->assertDatabaseHas('accounts', [
            'id' => $this->admin->account_id,
            'name' => 'Northstar Talent',
            'account_type' => 'company',
            'locale' => 'fr',
        ]);
    }

    public function test_reports_hub_renders_report_cards_with_valid_destinations(): void
    {
        $this->actingAs($this->admin);

        $this->get('/reports')
            ->assertSuccessful()
            ->assertSeeText('Candidates')
            ->assertSeeText('Hiring Performance')
            ->assertSeeText('Jobs')
            ->assertSeeText('Leaderboard')
            ->assertSeeText('Sales')
            ->assertSeeText('Open report')
            ->assertSee('/reports/candidates', false)
            ->assertSee('/reports/hiring-performance', false)
            ->assertSee('/reports/jobs', false)
            ->assertSee('/reports/leaderboard', false)
            ->assertSee('/reports/sales', false);
    }
}
