<?php

namespace Tests\Feature;

use App\Filament\Pages\Administration\Features;
use App\Filament\Pages\SourcingHub;
use App\Filament\Resources\Administration\Archive\Candidates\Pages\ManageArchivedCandidates;
use App\Filament\Resources\Administration\Gdpr\Pages\ManageGdprTracking;
use App\Models\Candidate;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_switching_a_feature_off_blocks_its_pages(): void
    {
        $this->get('/reports')->assertSuccessful();

        Livewire::test(Features::class)->fillForm(['reports' => false])->call('save');

        $this->get('/reports')->assertForbidden();
    }

    public function test_archived_candidate_can_be_restored(): void
    {
        $candidate = Candidate::query()->firstOrFail();
        $candidate->delete();

        Livewire::test(ManageArchivedCandidates::class)
            ->assertCanSeeTableRecords([$candidate])
            ->callAction(TestAction::make('restore')->table($candidate));

        $this->assertNull($candidate->fresh()->deleted_at);
    }

    public function test_gdpr_consent_can_be_marked_in_bulk(): void
    {
        $ids = Candidate::query()->pluck('id')->all();

        Livewire::test(ManageGdprTracking::class)
            ->selectTableRecords($ids)
            ->callAction(TestAction::make('mark_given')->table()->bulk());

        $this->assertSame(0, Candidate::query()->where('gdpr_consent', '!=', 'given')->count());
    }

    public function test_sourcing_hub_lists_only_candidates_without_a_match(): void
    {
        $matched = Candidate::query()->has('matches')->firstOrFail();
        $free = Candidate::query()->doesntHave('matches')->first();

        $test = Livewire::test(SourcingHub::class)->assertCanNotSeeTableRecords([$matched]);

        if ($free) {
            $test->assertCanSeeTableRecords([$free]);
        }
    }
}
