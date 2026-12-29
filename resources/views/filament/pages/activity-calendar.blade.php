<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button color="gray" outlined wire:click="today">Today</x-filament::button>
            <x-filament::icon-button icon="heroicon-o-chevron-left" label="Previous" wire:click="step(-1)" />
            <x-filament::icon-button icon="heroicon-o-chevron-right" label="Next" wire:click="step(1)" />
            <h2 class="text-base font-semibold">{{ $this->heading() }}</h2>
        </div>

        @php
            [$from, $until] = $this->range();
            $events = $this->events();
            $mode = $this->calendarMode();
        @endphp

        <div class="mt-4 overflow-x-auto">
            <div @class(['grid gap-px bg-gray-200 dark:bg-gray-700', 'grid-cols-7 min-w-[48rem]' => $mode !== 'day', 'grid-cols-1' => $mode === 'day'])>
                @for ($day = $from; $day <= $until; $day = $day->addDay())
                    <div wire:key="day-{{ $day->toDateString() }}" @class([
                        'space-y-1 bg-white p-2 dark:bg-gray-900',
                        'min-h-28' => $mode === 'month',
                        'min-h-64' => $mode !== 'month',
                        'opacity-50' => $mode === 'month' && ! $day->isSameMonth($this->anchor()),
                    ])>
                        <div @class(['text-xs font-medium', 'text-primary-600' => $day->isToday()])>
                            {{ $day->format($mode === 'month' ? 'D j' : 'D j M') }}
                        </div>

                        @foreach ($events->get($day->toDateString(), []) as $activity)
                            <button
                                type="button"
                                wire:key="activity-{{ $activity->id }}"
                                wire:click="mountAction('editActivity', { id: {{ $activity->id }} })"
                                @class([
                                    'block w-full truncate rounded-md px-2 py-1 text-start text-xs',
                                    'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-400' => $activity->status !== 'completed',
                                    'bg-gray-100 text-gray-500 line-through dark:bg-gray-800' => $activity->status === 'completed',
                                ])
                            >
                                {{ $activity->starts_at->format('H:i') }} {{ $activity->title }}
                            </button>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
