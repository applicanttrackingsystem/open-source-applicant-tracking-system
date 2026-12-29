<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\ActivityViews;
use App\Models\Activity;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

class ActivityCalendar extends Page
{
    protected static string $resource = ActivityResource::class;

    protected string $view = 'filament.pages.activity-calendar';

    #[Url]
    public string $mode = 'month';

    #[Url]
    public ?string $date = null;

    public function mount(): void
    {
        abort_unless(ActivityResource::canViewAny(), 403);
    }

    public function getTitle(): string
    {
        return 'Activities';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [ActivityResource::createAction(), ...ActivityViews::actions($this->calendarMode())];
    }

    public function calendarMode(): string
    {
        return in_array($this->mode, ['day', 'week', 'month'], true) ? $this->mode : 'month';
    }

    public function anchor(): CarbonImmutable
    {
        // The date comes from the address bar, so anything unreadable means today.
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->date) ? CarbonImmutable::parse($this->date) : CarbonImmutable::today();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function range(): array
    {
        $day = $this->anchor();

        return match ($this->calendarMode()) {
            'day' => [$day->startOfDay(), $day->endOfDay()],
            'week' => [$day->startOfWeek(), $day->endOfWeek()],
            default => [$day->startOfMonth()->startOfWeek(), $day->endOfMonth()->endOfWeek()],
        };
    }

    public function heading(): string
    {
        [$from, $until] = $this->range();

        return match ($this->calendarMode()) {
            'day' => $this->anchor()->format('l, j F Y'),
            'week' => $from->format('j M').' – '.$until->format('j M Y'),
            default => $this->anchor()->format('F Y'),
        };
    }

    public function step(int $direction): void
    {
        $day = $this->anchor();
        $direction = $direction < 0 ? -1 : 1;

        $next = match ($this->calendarMode()) {
            'day' => $day->addDays($direction),
            'week' => $day->addWeeks($direction),
            default => $day->addMonthsNoOverflow($direction),
        };

        $this->date = $next->toDateString();
    }

    public function today(): void
    {
        $this->date = null;
    }

    /** @return Collection<string, Collection<int, Activity>> activities of the shown days, keyed by date */
    public function events(): Collection
    {
        [$from, $until] = $this->range();

        return Activity::query()
            ->whereBetween('starts_at', [$from, $until])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Activity $activity) => $activity->starts_at->toDateString());
    }

    public function editActivityAction(): Action
    {
        return ActivityResource::editAction(EditAction::make('editActivity')
            ->record(fn (array $arguments): Activity => Activity::query()->findOrFail($arguments['id'] ?? 0))
            ->schema(fn ($schema) => ActivityResource::form($schema))
            ->authorize(fn (Activity $record): bool => ActivityResource::canEdit($record))
            ->modalWidth('2xl'));
    }
}
