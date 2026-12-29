<div class="flex flex-col gap-3 {{ $font === 'serif' ? 'font-serif' : 'font-sans' }}">
    @if (filled($sender ?? null))
        <div class="text-xs text-gray-500">{{ $sender }}</div>
    @endif
    <x-filament::section compact>
        <x-slot name="heading">{{ $candidate->full_name }}</x-slot>
        @if ($candidate->current_position)
            <x-slot name="description">{{ $candidate->current_position }}{{ $candidate->current_company ? ' · '.$candidate->current_company : '' }}</x-slot>
        @endif
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo" class="h-10 w-auto">
        @endif
        @if ($watermark)
            <x-filament::badge color="gray">{{ $watermark }}</x-filament::badge>
        @endif
    </x-filament::section>

    @if (in_array('contact', $sections))
        <x-filament::section heading="Contact" compact>
            <div class="text-sm">{{ collect([$candidate->email, $candidate->phone, $candidate->location])->filter()->implode(' · ') ?: '—' }}</div>
        </x-filament::section>
    @endif

    @if (in_array('summary', $sections) && $candidate->description)
        <x-filament::section heading="Summary" compact>
            <div class="whitespace-pre-line text-sm">{{ $candidate->description }}</div>
        </x-filament::section>
    @endif

    @if (in_array('experience', $sections) && $candidate->experiences->isNotEmpty())
        <x-filament::section heading="Experience" compact>
            @foreach ($candidate->experiences as $experience)
                <div class="mb-2 text-sm">
                    <div class="font-semibold">{{ $experience->job_title }} · {{ $experience->employer }}</div>
                    <div class="text-gray-500">{{ $experience->start_date?->format('M Y') }} – {{ $experience->is_current ? 'Present' : $experience->end_date?->format('M Y') }}</div>
                    @if ($experience->description)
                        <div class="whitespace-pre-line">{{ $experience->description }}</div>
                    @endif
                </div>
            @endforeach
        </x-filament::section>
    @endif

    @if (in_array('education', $sections) && $candidate->educations->isNotEmpty())
        <x-filament::section heading="Education" compact>
            @foreach ($candidate->educations as $education)
                <div class="mb-2 text-sm">
                    <div class="font-semibold">{{ $education->degree }} · {{ $education->school }}</div>
                    <div class="text-gray-500">{{ $education->start_date?->format('Y') }} – {{ $education->end_date?->format('Y') }}</div>
                </div>
            @endforeach
        </x-filament::section>
    @endif

    @if (in_array('skills', $sections) && $candidate->skills->isNotEmpty())
        <x-filament::section heading="Skills" compact>
            <div class="flex flex-wrap gap-1">
                @foreach ($candidate->skills as $skill)
                    <x-filament::badge>{{ $skill->name }}</x-filament::badge>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    @if (in_array('languages', $sections) && filled($candidate->languages))
        <x-filament::section heading="Languages" compact>
            <div class="text-sm">{{ is_array($candidate->languages) ? implode(', ', $candidate->languages) : $candidate->languages }}</div>
        </x-filament::section>
    @endif
</div>
