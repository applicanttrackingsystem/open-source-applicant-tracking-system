<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\JobPipelineStage;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_install_gives_a_working_workspace(): void
    {
        foreach (['company' => 'Departments', 'agency' => 'Clients'] as $type => $word) {
            $this->artisan('app:install', ['--company' => 'Acme', '--type' => $type, '--name' => 'First Admin', '--email' => "{$type}@example.test", '--password' => 'a-long-secret'])
                ->assertSuccessful();
            $admin = User::query()->where('email', "{$type}@example.test")->firstOrFail();

            $this->assertTrue($admin->isAdmin());
            $this->assertSame($type === 'agency', JobPipelineStage::query()->where('name', 'Client Interview')->whereHas('pipeline', fn ($q) => $q->where('account_id', $admin->account_id))->exists());
            $this->actingAs($admin);
            $this->assertSame(9, JobPipelineStage::query()->whereHas('pipeline', fn ($q) => $q->where('account_id', $admin->account_id))->count());

            // A new admin is walked through setup first.
            $this->get('/dashboard')->assertRedirect('/onboarding');

            foreach (['/clients', '/jobs', '/jobs/create', '/candidates', '/candidates/create', '/employees', '/reports', '/administration', '/administration/subscription', '/settings', '/copilot', '/inbox', '/activities', '/folders'] as $url) {
                $this->assertTrue($this->get($url)->isSuccessful(), "{$type}: {$url}");
            }

            $this->assertStringContainsString($word, $this->get('/clients')->getContent());
        }
    }

    public function test_bad_input_creates_nothing(): void
    {
        $this->artisan('app:install', ['--company' => 'Acme', '--type' => 'school', '--name' => 'A', '--email' => 'nope', '--password' => 'short'])->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_demo_data_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--force' => true]);
        $this->assertSame(0, User::query()->count());
    }

    public function test_demo_workspace_is_complete_and_opens(): void
    {
        Storage::fake(Attachment::DISK);
        $this->artisan('app:install', ['--demo' => true])->assertSuccessful();
        $admin = User::query()->where('email', DemoSeeder::EMAIL)->firstOrFail();
        $this->actingAs($admin);

        foreach (['/dashboard', '/clients', '/clients/board', '/clients/1', '/jobs', '/jobs/board', '/jobs/1', '/jobs/1/board', '/candidates', '/candidates/1', '/matches', '/employees', '/contacts', '/activities', '/inbox', '/folders', '/reports', '/reports/sales', '/job-requisitions', '/careers/bright-path', '/careers/bright-path/1'] as $url) {
            $this->assertTrue($this->get($url)->isSuccessful(), $url);
        }

        // A second run must not double the records.
        $this->artisan('app:install', ['--demo' => true])->assertFailed();
    }
}
