<div class="job-report">
    <div class="job-report-totals">
        @foreach ($totals as $label => $value)
            <x-filament::section compact>
                <p class="job-report-number">{{ $value }}</p>
                <p class="text-sm">{{ $label }}</p>
            </x-filament::section>
        @endforeach
    </div>

    @foreach (['Sources of candidates' => $sources, 'Pipeline performance' => $stages] as $heading => $rows)
        <x-filament::section :heading="$heading">
            @forelse ($rows as $label => $count)
                <div class="job-report-row">
                    <span>{{ $label }}</span>
                    <progress max="{{ max($total, 1) }}" value="{{ $count }}" aria-label="{{ $label }}"></progress>
                    <span>{{ $count }}</span>
                </div>
            @empty
                <p class="text-sm">No candidates yet.</p>
            @endforelse
        </x-filament::section>
    @endforeach
</div>
