<?php

namespace Tests\Feature;

use App\Filament\Widgets\AgencyNotifications;
use App\Filament\Widgets\AgencyTopPerformers;
use App\Filament\Widgets\HiringFunnelChart;
use App\Filament\Widgets\KpiOverview;
use App\Models\Attachment;
use App\Models\User;
use App\Services\Notifier;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Attachment::DISK);
        $this->artisan('app:install', ['--demo' => true])->assertSuccessful();
        $this->actingAs(User::query()->where('email', DemoSeeder::EMAIL)->firstOrFail());
    }

    public function test_top_performers_shows_every_number(): void
    {
        Livewire::test(AgencyTopPerformers::class)
            ->assertSee(['Nora Ellis', 'Placements', 'Candidates', 'Jobs'])
            ->assertTableColumnStateSet('candidates_count', 12, auth()->user())
            ->assertTableColumnStateSet('placed_count', 2, auth()->user());
    }

    public function test_numbers_and_funnel_open(): void
    {
        Livewire::test(KpiOverview::class)->assertOk()->assertSee(['Open jobs', 'New candidates', 'Offers']);
        Livewire::test(HiringFunnelChart::class)->assertOk();
        Livewire::test(AgencyNotifications::class)->assertSee('Divya Pillai applied for Registered Nurse.');
    }

    public function test_a_notification_does_not_wait_for_a_queue_worker(): void
    {
        config(['queue.default' => 'database']);
        $marcus = User::query()->where('email', 'marcus@openats.test')->firstOrFail();

        Notifier::send($marcus, 'stage_changes', 'Moved', 'Amara moved to Offered.');

        $this->assertSame('Moved', $marcus->notifications()->firstOrFail()->data['title']);
    }
}
