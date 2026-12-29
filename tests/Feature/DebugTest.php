<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebugTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug(): void
    {
        $this->withoutExceptionHandling();
        $this->seed();
        $admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($admin);
        $org = Organization::first();
        $job = Job::first();
        $cand = Candidate::first();
        foreach (['/clients/board', '/clients/'.$org->id, '/clients/'.$org->id.'/edit', '/jobs/'.$job->id.'/board', '/candidates/'.$cand->id] as $url) {
            try {
                $r = $this->get($url);
                fwrite(STDERR, $url.' => '.$r->getStatusCode()."\n");
            } catch (\Throwable $e) {
                fwrite(STDERR, $url.' => '.get_class($e).': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine()."\n");
            }
        }
        $this->assertTrue(true);
    }
}
