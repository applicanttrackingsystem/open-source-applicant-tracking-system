<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports\ReportViewer;
use App\Models\User;
use App\Services\Reports\ReportCatalog;
use App\Support\Terminology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_every_report_runs_and_opens(): void
    {
        foreach (ReportCatalog::reports() as $slug => $report) {
            if ($report['category'] === 'sales' && ! Terminology::isAgency()) {
                continue;
            }

            $result = ReportCatalog::run($slug, now()->startOfYear(), now()->endOfDay());
            $this->assertArrayHasKey('rows', $result['table'], $slug);
            $this->get("/reports/{$report['category']}/{$slug}")->assertOk();
        }
    }

    public function test_report_downloads_as_csv(): void
    {
        Livewire::test(ReportViewer::class, ['category' => 'hiring-performance', 'report' => 'placement-ratio-by-source'])
            ->callAction('download')
            ->assertFileDownloaded('placement-ratio-by-source-'.now()->format('Y-m-d').'.csv');
    }

    /* Rule: reports need the report permission, not just a login. */
    public function test_a_person_without_the_permission_is_refused(): void
    {
        $other = auth()->user()->replicate();
        $other->email = 'norole@openats.test';
        $other->save();
        $this->flushSession();
        $this->actingAs($other);

        $this->get('/reports')->assertForbidden();
        $this->get('/reports/candidates')->assertForbidden();
        $this->get('/reports/candidates/candidates-created')->assertForbidden();
    }
}
