<?php

namespace Tests\Feature\Filament\Resources\Candidates\Pages;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Models\Candidate;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ViewCandidateTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
    }

    public function test_candidate_summary_uses_profile_cards_and_combined_tabs(): void
    {
        $this->actingAs($this->admin);
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->assertSeeText($candidate->full_name)
            ->assertSeeText('Candidate Details')
            ->assertSeeText('Skills')
            ->assertSeeText('Additional Information')
            ->assertSeeText('Summary')
            ->assertSeeText('Experience')
            ->assertSeeHtml('edit_first_name')
            ->assertSeeText('Latest History');
    }

    public function test_candidates_list_opens_the_profile_in_a_slide_over(): void
    {
        $this->actingAs($this->admin);
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ListCandidates::class)
            ->assertTableActionExists(
                'view',
                fn (Action $action): bool => $action->isModalSlideOver(),
                $candidate->getKey(),
            )
            ->mountTableAction('view', $candidate->getKey())
            ->assertActionMounted(TestAction::make('view')->table($candidate->getKey()));
    }

    public function test_admin_can_edit_a_candidate_detail_from_the_summary(): void
    {
        $this->actingAs($this->admin);
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->callAction(
                TestAction::make('edit_current_position')->schemaComponent('current_position'),
                data: ['value' => 'Updated position'],
            )
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->getKey(),
            'current_position' => 'Updated position',
            'updated_by' => $this->admin->getKey(),
        ]);
    }

    public function test_candidate_detail_edit_action_validates_required_fields(): void
    {
        $this->actingAs($this->admin);
        $candidate = Candidate::query()->firstOrFail();
        $originalName = $candidate->first_name;

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->callAction(
                TestAction::make('edit_first_name')->schemaComponent('first_name'),
                data: ['value' => str_repeat('a', 101)],
            )
            ->assertHasFormErrors(['value' => 'max']);

        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->getKey(),
            'first_name' => $originalName,
        ]);
    }

    public function test_admin_can_attach_candidate_tags_from_the_profile(): void
    {
        $this->actingAs($this->admin);
        $candidate = Candidate::query()->firstOrFail();
        $tag = Tag::query()->create([
            'account_id' => $this->admin->account_id,
            'entity_type' => 'candidate',
            'name' => 'Priority',
        ]);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->callAction(
                TestAction::make('manageTags')->schemaComponent('tag_actions', schema: 'headerInfolist'),
                data: ['tags' => [$tag->getKey()]],
            )
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('taggables', [
            'tag_id' => $tag->getKey(),
            'entity_id' => $candidate->getKey(),
        ]);
    }

    public function test_view_only_user_cannot_edit_candidate_details(): void
    {
        $viewer = User::query()->create([
            'account_id' => $this->admin->account_id,
            'name' => 'Viewer User',
            'email' => 'viewer@openats.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $viewer->roles()->attach(Role::query()->where('name', 'Viewer')->firstOrFail());

        $this->actingAs($viewer);
        $candidate = Candidate::query()->firstOrFail();
        $originalPosition = $candidate->current_position;

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->assertDontSeeHtml('edit_first_name');

        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->getKey(),
            'current_position' => $originalPosition,
        ]);
    }
}
