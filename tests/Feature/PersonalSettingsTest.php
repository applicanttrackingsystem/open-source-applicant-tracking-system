<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\EmailSettings;
use App\Filament\Pages\Settings\NotificationSettings;
use App\Filament\Pages\Settings\Preferences;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PersonalSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_preferences_are_saved_on_the_user(): void
    {
        $user = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($user);

        Livewire::test(Preferences::class)
            ->fillForm(['currency' => 'INR', 'time_format' => 'g:i A'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('INR', $user->fresh()->preferences['display']['currency']);
    }

    public function test_notifications_and_email_settings_save_without_overwriting_each_other(): void
    {
        $user = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($user);

        Livewire::test(NotificationSettings::class)->fillForm(['email_stage_changes' => true])->call('save');
        Livewire::test(EmailSettings::class)->fillForm(['sender_name' => 'Recruiting team'])->call('save');

        $preferences = $user->fresh()->preferences;
        $this->assertTrue($preferences['notifications']['email_stage_changes']);
        $this->assertSame('Recruiting team', $preferences['email']['sender_name']);
    }
}
