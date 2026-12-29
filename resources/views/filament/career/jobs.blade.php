<div class="space-y-4">
    @if (filled($theme['headline']) || filled($theme['about']))
        <x-filament::section>
            @if (filled($theme['headline']))
                <h1 class="text-2xl font-bold">{{ $theme['headline'] }}</h1>
            @endif
            @if (filled($theme['about']))
                <div class="prose mt-2 max-w-none text-sm">{!! str($theme['about'])->sanitizeHtml() !!}</div>
            @endif
        </x-filament::section>
    @endif

    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
        <x-filament::input type="search" wire:model.live.debounce.400ms="search" placeholder="Search by title or location" />
    </x-filament::input.wrapper>

    @forelse ($jobs as $job)
        <a href="{{ route('careers.job', ['slug' => $this->slug, 'job' => $job->id]) }}" class="block" wire:key="job-{{ $job->id }}">
            <x-filament::section>
                <p class="font-semibold text-primary-600">{{ $job->position_name }}</p>
                <p class="text-sm text-gray-500">{{ collect([$job->location, $job->is_remote ? 'Remote' : null, \App\Support\Options::contractTypes()[$job->contract_type] ?? null])->filter()->implode(' · ') }}</p>
            </x-filament::section>
        </a>
    @empty
        <x-filament::empty-state heading="No open positions" description="Please check again later." icon="heroicon-o-briefcase" />
    @endforelse
</div>
