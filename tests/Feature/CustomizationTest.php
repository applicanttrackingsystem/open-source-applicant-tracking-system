<?php

namespace Tests\Feature;

use App\Filament\Pages\Administration\Customization\CreationFormPage;
use App\Filament\Pages\Administration\Customization\DashboardWidgets;
use App\Filament\Pages\Administration\Customization\TerminologyPage;
use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Support\FormCustomization;
use App\Support\Terminology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_unticked_creation_form_fields_are_stored_as_hidden(): void
    {
        Livewire::test(CreationFormPage::class, ['entity' => 'contacts-and-guests'])
            ->fillForm(['shown' => ['display_name', 'location']])
            ->call('save');

        $hidden = FormCustomization::hiddenFields('contact');
        $this->assertContains('phone', $hidden);
        $this->assertNotContains('location', $hidden);
    }

    public function test_unknown_creation_form_entity_is_not_found(): void
    {
        $this->get('/administration/customization/nonsense/creation-form')->assertNotFound();
    }

    public function test_renamed_organizations_show_everywhere(): void
    {
        Livewire::test(TerminologyPage::class)
            ->fillForm(['organization_singular' => 'Division', 'organization_plural' => 'Divisions'])
            ->call('save');

        $this->assertSame('Divisions', Terminology::organizations());
    }

    public function test_dashboard_only_shows_ticked_widgets(): void
    {
        Livewire::test(DashboardWidgets::class)->fillForm(['widgets' => ['notifications']])->call('save');

        $this->assertCount(1, (new Dashboard)->getWidgets());
    }
}
