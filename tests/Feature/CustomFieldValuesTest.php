<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\EditCandidate;
use App\Filament\Resources\Matches\Pages\ListMatches;
use App\Models\Candidate;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\JobMatch;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomFieldValuesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_candidate_custom_field_saves_and_reloads(): void
    {
        $definition = CustomFieldDefinition::query()->create([
            'account_id' => 1, 'entity_type' => 'candidate', 'category' => 'General', 'name' => 'Notice period', 'field_type' => 'text', 'sort_order' => 1,
        ]);
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(EditCandidate::class, ['record' => $candidate->getKey()])
            ->fillForm(['custom_field_'.$definition->id => '30 days'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('30 days', CustomFieldValue::query()
            ->where('definition_id', $definition->id)->where('entity_id', $candidate->id)->value('value_text'));

        Livewire::test(EditCandidate::class, ['record' => $candidate->getKey()])
            ->assertFormSet(['custom_field_'.$definition->id => '30 days']);
    }

    public function test_match_custom_fields_action_saves_value(): void
    {
        $definition = CustomFieldDefinition::query()->create([
            'account_id' => 1, 'entity_type' => 'match', 'category' => 'General', 'name' => 'Offer amount', 'field_type' => 'number', 'sort_order' => 1,
        ]);
        $match = JobMatch::query()->firstOrFail();

        Livewire::test(ListMatches::class)
            ->callAction(TestAction::make('customFields')->table($match), ['custom_field_'.$definition->id => 1200])
            ->assertHasNoActionErrors();

        $this->assertEquals(1200, CustomFieldValue::query()
            ->where('definition_id', $definition->id)->where('entity_id', $match->id)->value('value_number'));
    }
}
