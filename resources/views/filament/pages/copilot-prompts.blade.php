<div class="flex flex-col gap-2">
    <p class="text-sm text-gray-500">Attach a candidate or job with the + button so the answer uses its data.</p>
    @foreach (\App\Filament\Pages\Copilot::PROMPTS as $group => $prompts)
        <p class="copilot-label">{{ $group }}</p>
        @foreach ($prompts as $index => [$title, $description])
            <button type="button" class="copilot-card" wire:click="usePrompt('{{ $group }}', {{ $index }})">
                <x-filament::icon icon="heroicon-o-sparkles" />
                <span>{{ $title }}<small>{{ $description }}</small></span>
            </button>
        @endforeach
    @endforeach
</div>
