<div>
    <x-filament::section heading="Recommendations" description="Candidates not on this job, ranked by shared skills, job title and city. No AI is used.">
        @if (! $ready)
            <x-filament::empty-state icon="heroicon-o-document-magnifying-glass" heading="Job details are incomplete" description="Add at least 250 characters of description or requirements, and a location or Remote, to see recommendations.">
                <x-slot name="footer">
                    <x-filament::button tag="a" :href="\App\Filament\Resources\Jobs\JobResource::getUrl('edit', ['record' => $this->getOwnerRecord()])">Update job</x-filament::button>
                </x-slot>
            </x-filament::empty-state>
        @else
            @forelse ($recommendations as $row)
                <div class="job-recommendation" wire:key="recommendation-{{ $row['candidate']->id }}">
                    <x-filament::badge :color="$row['score'] >= 60 ? 'success' : 'warning'">{{ $row['score'] }}%</x-filament::badge>
                    <div class="job-recommendation-body">
                        <x-filament::link :href="\App\Filament\Resources\Candidates\CandidateResource::getUrl('view', ['record' => $row['candidate']])">{{ $row['candidate']->full_name }}</x-filament::link>
                        <small>{{ implode(' · ', $row['reasons']) }}</small>
                    </div>
                    @if (auth()->user()->hasPermission('matches.create'))
                        <x-filament::button size="sm" wire:click="add({{ $row['candidate']->id }})">Add to job</x-filament::button>
                    @endif
                </div>
            @empty
                <p class="text-sm">No other candidate shares skills, title or city with this job.</p>
            @endforelse
        @endif
    </x-filament::section>
</div>
