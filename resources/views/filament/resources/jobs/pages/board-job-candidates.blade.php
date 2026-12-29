<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:grid-cols-5" x-data="{ dragging: null }">
        @foreach ($this->getStages() as $stage)
            @php($items = $this->getMatches()->get($stage->id, collect()))
            <div
                class="flex min-h-[18rem] flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900"
                @dragover.prevent
                @drop.prevent="if (dragging) { $wire.move(dragging, {{ $stage->id }}); dragging = null }"
            >
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ $stage->name }}</span>
                    <span class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-gray-500 shadow-sm dark:bg-gray-800 dark:text-gray-300">{{ $items->count() }}</span>
                </div>

                <div class="flex flex-col gap-2">
                    @forelse ($items as $match)
                        <div
                            draggable="true"
                            @dragstart="dragging = {{ $match->id }}"
                            @dragend="dragging = null"
                            class="cursor-grab rounded-lg border border-gray-200 bg-white p-3 shadow-sm transition hover:shadow-md dark:border-gray-700 dark:bg-gray-800"
                        >
                            <a href="{{ \App\Filament\Resources\Candidates\CandidateResource::getUrl('view', ['record' => $match->candidate]) }}" class="block text-sm font-semibold text-gray-900 hover:text-primary-600 dark:text-white">
                                {{ $match->candidate?->full_name }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $match->candidate?->current_position ?? '—' }}</p>
                            <div class="mt-2 flex items-center justify-between text-xs">
                                <span class="rounded-full bg-primary-50 px-2 py-0.5 font-medium text-primary-700 dark:bg-primary-900/40 dark:text-primary-300">
                                    AI {{ $match->ai_score ?? '—' }}
                                </span>
                                <span class="text-gray-400">{{ $match->daysInStage() }}d</span>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-xs text-gray-400 dark:border-gray-700">
                            Drop candidates here
                        </p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
