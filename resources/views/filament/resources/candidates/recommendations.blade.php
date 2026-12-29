@php($rows = app(\App\Services\JobRecommendations::class)->jobsFor($candidate))

<div style="display:flex;flex-direction:column;gap:.75rem">
    <p>Open jobs this candidate is not on, ranked by shared skills, job title and city. No AI is used.</p>

    @forelse ($rows as $row)
        <div style="border:1px solid rgb(128 128 128 / .25);border-radius:.75rem;padding:.75rem 1rem;display:flex;justify-content:space-between;gap:1rem">
            <div>
                <x-filament::link :href="\App\Filament\Resources\Jobs\JobResource::getUrl('view', ['record' => $row['job']])">{{ $row['job']->position_name }}</x-filament::link>
                <div style="font-size:.875rem">{{ implode(' · ', $row['reasons']) }}</div>
            </div>
            <x-filament::badge>{{ $row['score'] }}</x-filament::badge>
        </div>
    @empty
        <p><strong>No Jobs found.</strong> Add skills, a current position or a location to the candidate to get matches.</p>
    @endforelse
</div>
