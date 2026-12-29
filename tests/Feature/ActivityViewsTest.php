<?php

namespace Tests\Feature;

use App\Filament\Resources\Activities\Pages\ActivityCalendar;
use App\Filament\Resources\Activities\Pages\ManageActivities;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
        Activity::query()->delete();
    }

    private function activity(string $title, $when, string $status = 'open'): Activity
    {
        return Activity::query()->create([
            'account_id' => auth()->user()->account_id, 'created_by' => auth()->id(),
            'title' => $title, 'type' => 'call', 'starts_at' => $when, 'status' => $status,
        ]);
    }

    /* Rule: the list opens on what is still to do; the rest is under its own tab. */
    public function test_tabs_split_upcoming_past_due_and_done(): void
    {
        $next = $this->activity('Next', now()->addDay());
        $late = $this->activity('Late', now()->subDays(3));
        $done = $this->activity('Done', now()->subDay(), 'completed');

        Livewire::test(ManageActivities::class)
            ->assertCanSeeTableRecords([$next])->assertCanNotSeeTableRecords([$late, $done])
            ->set('activeTab', 'past_due')->assertCanSeeTableRecords([$late])->assertCanNotSeeTableRecords([$next, $done])
            ->set('activeTab', 'done')->assertCanSeeTableRecords([$done])->assertCanNotSeeTableRecords([$next, $late]);
    }

    public function test_activity_without_a_related_record_keeps_attendees(): void
    {
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(ManageActivities::class)
            ->callTableAction('create', data: ['title' => 'Catch up', 'type' => 'meeting', 'attendeeCandidates' => [$candidate->id]])
            ->assertHasNoTableActionErrors();

        $activity = Activity::query()->where('title', 'Catch up')->firstOrFail();
        $this->assertSame([$candidate->id], $activity->attendeeCandidates()->pluck('candidates.id')->all());
        $this->assertSame([auth()->id()], $activity->assignees()->pluck('users.id')->all());
    }

    public function test_calendar_shows_the_day_week_and_month(): void
    {
        $this->travelTo('2026-12-16 09:00');
        $activity = $this->activity('Calendar call', '2026-12-18 11:00');

        foreach (['month', 'week'] as $mode) {
            Livewire::test(ActivityCalendar::class)->set('mode', $mode)->assertSee('Calendar call');
        }

        Livewire::test(ActivityCalendar::class)->set('mode', 'day')->assertDontSee('Calendar call')
            ->call('step', 1)->call('step', 1)->assertSee('Calendar call')
            ->set('date', 'nonsense')->assertOk();

        Livewire::test(ActivityCalendar::class)
            ->mountAction('editActivity', ['id' => $activity->id])
            ->assertActionMounted('editActivity');
    }
}
