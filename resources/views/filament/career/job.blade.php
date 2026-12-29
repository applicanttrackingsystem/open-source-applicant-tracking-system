<div class="space-y-6">
    <a href="{{ route('careers.index', ['slug' => $this->slug]) }}" class="text-sm text-primary-600">&larr; All open positions</a>

    <x-filament::section>
        <x-slot name="heading">{{ $job->position_name }}</x-slot>
        <p class="text-sm text-gray-500">{{ collect([$job->location, $job->is_remote ? 'Remote' : null, \App\Support\Options::contractTypes()[$job->contract_type] ?? null])->filter()->implode(' · ') }}</p>
        @if ($theme['show_salary'] && ($job->min_salary || $job->max_salary))
            <p class="mt-1 text-sm font-medium">{{ $job->currency }} {{ collect([$job->min_salary, $job->max_salary])->filter()->map(fn ($amount) => number_format((float) $amount))->unique()->implode(' – ') }}{{ $job->salary_frequency ? ' '.strtolower($job->salary_frequency) : '' }}</p>
        @endif
        @if (filled($job->description))
            <div class="prose mt-4 max-w-none text-sm">{!! str($job->description)->sanitizeHtml() !!}</div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">{{ $referring ? 'Refer someone' : 'Apply' }}</x-slot>
        @if ($mayRefer && ! $sent)
            <x-slot name="afterHeader">
                @if ($referring)
                    <a href="{{ route('careers.job', ['slug' => $this->slug, 'job' => $job->id]) }}" class="text-sm text-primary-600">Apply yourself</a>
                @else
                    <a href="{{ route('careers.refer', ['slug' => $this->slug, 'job' => $job->id]) }}" class="text-sm text-primary-600">Refer someone</a>
                @endif
            </x-slot>
        @endif
        @if ($sent)
            <p>{{ $referring ? 'Thank you. We will get in touch with them.' : ($theme['thanks'] ?: 'Thank you. Your application has been sent.') }}</p>
        @else
            <form wire:submit="apply" class="space-y-6">
                {{ $this->form }}
                <input type="text" wire:model="website" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
                <x-filament::button type="submit" wire:loading.attr="disabled">{{ $referring ? 'Send referral' : 'Send application' }}</x-filament::button>
            </form>
        @endif
    </x-filament::section>
    @if ($posting && ! $referring)
        <script type="application/ld+json">{!! json_encode($posting, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</div>
