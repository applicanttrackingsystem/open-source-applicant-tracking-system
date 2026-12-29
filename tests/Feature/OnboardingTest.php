<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Onboarding;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * First-run onboarding for the account admin.
 *
 * Steps: system type, where to start, role, invite team, experience.
 * Invite emails are only logged until SMTP is set.
 */
class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->admin->account->update(['settings' => null]);
        $this->actingAs($this->admin);
    }

    /**
     * A new admin opening Home is redirected to onboarding.
     */
    public function test_new_admin_is_sent_to_onboarding(): void
    {
        $this->get('/dashboard')->assertRedirect(Onboarding::getUrl());
        $this->get('/onboarding')->assertSuccessful();
    }

    /**
     * Answers are saved, invited people are created,
     * and Home shows the three-step welcome.
     */
    public function test_wizard_saves_answers_invites_and_shows_welcome(): void
    {
        Notification::fake();

        Livewire::test(Onboarding::class)
            ->set('systemType', 'company')->call('next')
            ->set('start', 'centralize')->call('next')
            ->set('role', 'Director')->call('next')
            ->set('emails', ['new.person@example.com', 'admin@openats.test'])->call('invite')
            ->set('experience', 'ATS')->set('source', 'LinkedIn')->call('finish')
            ->assertHasNoErrors()
            ->assertRedirect(Dashboard::getUrl());

        $account = $this->admin->account->refresh();
        $this->assertSame('company', $account->account_type);
        $this->assertSame('centralize', $account->setting('onboarding.start'));

        $invited = User::query()->where('email', 'new.person@example.com')->firstOrFail();
        $this->assertSame($account->id, $invited->account_id);
        $this->assertSame(['Recruiter'], $invited->roles->pluck('name')->all());
        Notification::assertSentTo($invited, ResetPassword::class);
        Notification::assertNotSentTo($this->admin, ResetPassword::class);

        $this->get('/dashboard')->assertSuccessful()->assertSee('three steps to get you started');

        Livewire::test(Dashboard::class)->call('dismissWelcome');
        $this->get('/dashboard')->assertDontSee('three steps to get you started');
    }

    /**
     * Required steps cannot be left empty.
     */
    public function test_answers_are_required(): void
    {
        Livewire::test(Onboarding::class)
            ->set('systemType', 'other')->call('next')
            ->assertHasErrors('systemType')
            ->set('step', 4)->set('systemType', 'agency')->call('finish')
            ->assertHasErrors('start');
    }

    /**
     * Only admins see onboarding.
     */
    public function test_non_admins_are_not_sent_to_onboarding(): void
    {
        $member = User::query()->create([
            'account_id' => $this->admin->account_id,
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        // The seeder signed the admin in, so drop that session before switching users.
        session()->flush();
        $this->actingAs($member);
        $this->get('/dashboard')->assertSuccessful();
        $this->get('/onboarding')->assertForbidden();
    }
}
