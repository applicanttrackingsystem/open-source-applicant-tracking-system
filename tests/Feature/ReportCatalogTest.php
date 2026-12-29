<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reports\ReportCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_catalog_has_fifty_three_reports(): void
    {
        $this->assertCount(53, ReportCatalog::reports());
    }

    public function test_every_report_runs_and_returns_the_full_shape(): void
    {
        foreach (array_keys(ReportCatalog::reports()) as $slug) {
            $result = ReportCatalog::run($slug, now()->subYear(), now());

            $this->assertArrayHasKey('stats', $result, $slug);
            $this->assertArrayHasKey('table', $result, $slug);
            $this->assertNotEmpty($result['table']['columns'], $slug);
        }
    }

    public function test_every_report_page_and_category_page_loads(): void
    {
        foreach (ReportCatalog::categories() as $category => $_) {
            $this->get("/reports/{$category}")->assertSuccessful();
        }

        foreach (ReportCatalog::reports() as $slug => $report) {
            $response = $this->get("/reports/{$report['category']}/{$slug}");
            $this->assertTrue($response->isSuccessful(), "Failed loading report {$slug}: HTTP {$response->getStatusCode()}");
        }
    }

    public function test_report_in_the_wrong_category_is_not_found(): void
    {
        $this->get('/reports/jobs/candidates-created')->assertNotFound();
    }
}
