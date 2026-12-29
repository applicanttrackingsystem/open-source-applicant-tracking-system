<div class="space-y-4">
    <x-filament::section heading="Open jobs for {{ $vendor->name }}">
        @forelse ($jobs as $job)
            <details class="border-b border-gray-100 py-2 last:border-0" wire:key="job-{{ $job->id }}">
                <summary class="cursor-pointer font-medium">{{ $job->position_name }} <span class="text-sm font-normal text-gray-500">{{ $job->location }}</span></summary>
                <div class="prose mt-2 max-w-none text-sm">{!! str((string) $job->description)->sanitizeHtml() !!}</div>
            </details>
        @empty
            <p class="text-sm text-gray-500">There are no open jobs for you now.</p>
        @endforelse
    </x-filament::section>

    @if ($jobs->isNotEmpty())
        <x-filament::section heading="Send a candidate">
            @if ($sent)
                <p class="mb-4 font-medium" role="status">Thank you. The candidate was sent. You can send another one.</p>
            @endif
            <form wire:submit="submit" class="space-y-6">
                {{ $this->form }}
                <x-filament::button type="submit" wire:loading.attr="disabled">Send candidate</x-filament::button>
            </form>
        </x-filament::section>
    @endif

    <x-filament::section heading="Candidates you sent">
        @forelse ($submissions as $submission)
            @php($match = $submission->match())
            <div class="flex items-center justify-between gap-4 border-b border-gray-100 py-2 text-sm last:border-0" wire:key="sent-{{ $submission->id }}">
                <span><span class="font-medium">{{ $submission->submitted_name }}</span> <span class="text-gray-500">{{ $submission->job?->position_name }} · {{ $submission->created_at->format('d M Y') }}</span></span>
                {{-- Someone we already knew is not this agency's candidate, so their progress stays private. --}}
                <x-filament::badge :color="$match?->is_dropped ? 'gray' : 'primary'">{{ $submission->was_known ? 'Already on file' : ($match?->is_dropped ? 'Closed' : ($match?->stage?->name ?? 'Received')) }}</x-filament::badge>
            </div>
        @empty
            <p class="text-sm text-gray-500">Nobody yet.</p>
        @endforelse
    </x-filament::section>
</div>
