<x-filament-panels::page>
    <div class="job-board-bar">
        {{ $this->createJobAction }}
        <x-filament::input.wrapper>
            <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="Search position" aria-label="Search position" />
        </x-filament::input.wrapper>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="pipelineId" aria-label="Job pipeline">
                @foreach (\App\Models\JobPipeline::query()->orderBy('name')->get() as $pipeline)
                    <option value="{{ $pipeline->id }}">{{ $pipeline->name }} pipeline</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div class="job-board">
        @foreach ($this->columns() as $title => $jobs)
            <section class="job-board-column" wire:key="column-{{ $loop->index }}">
                <h2>{{ $title }} <x-filament::badge color="gray">{{ $jobs->count() }}</x-filament::badge></h2>
                @foreach ($jobs as $job)
                    <article class="job-board-card" wire:key="job-{{ $job->id }}">
                        <x-filament::link :href="\App\Filament\Resources\Jobs\JobResource::getUrl('view', ['record' => $job])">{{ $job->position_name }}</x-filament::link>
                        <small>{{ $job->organization?->name }}</small>
                        <small>{{ $job->owner?->displayName() }} · {{ $job->matches->where('is_dropped', false)->count() }} candidate(s)</small>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:change="setStatus({{ $job->id }}, $event.target.value)" aria-label="Status of {{ $job->position_name }}">
                                @foreach (\App\Enums\JobStatus::options() as $value => $label)
                                    <option value="{{ $value }}" @selected($job->status?->value === $value)>{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </article>
                @endforeach
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
