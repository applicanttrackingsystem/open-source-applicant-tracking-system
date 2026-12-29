<div class="space-y-6">
    <p class="text-sm text-gray-500">Signed in as {{ $contact->full_name }}. This page is private to you.</p>

    @forelse ($jobs as $job)
        <x-filament::section :heading="$job->position_name" wire:key="job-{{ $job->id }}">
            @forelse ($job->matches->filter(fn ($match) => $match->candidate) as $match)
                <div class="border-b border-gray-100 py-3 last:border-0">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $match->candidate->full_name }}</p>
                            <p class="text-sm text-gray-500">{{ collect([$match->candidate->current_position, $match->candidate->location])->filter()->implode(' · ') }}</p>
                        </div>
                        <x-filament::badge>{{ $match->stage?->name }}</x-filament::badge>
                    </div>
                    @if ($showFiles)
                        @foreach ($match->candidate->attachments->filter(fn ($file) => $file->kind === 'resume' || $file->is_visible_to_guests) as $file)
                            <a href="{{ $file->url() }}" target="_blank" class="mr-3 text-sm text-primary-600">{{ $file->file_name }}</a>
                        @endforeach
                    @endif
                    @if ($showNotes)
                        @foreach ($match->candidate->notes as $note)
                            <p class="mt-1 text-sm">{{ str($note->body)->stripTags() }}</p>
                        @endforeach
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">No candidates yet.</p>
            @endforelse
        </x-filament::section>
    @empty
        <x-filament::empty-state heading="Nothing shared yet" icon="heroicon-o-briefcase" />
    @endforelse
</div>
