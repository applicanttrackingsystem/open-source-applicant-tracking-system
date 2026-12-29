<x-filament-panels::page>
    <div style="max-width:{{ $searched ? '100%' : '52rem' }};width:100%;margin-inline:auto;display:flex;flex-direction:column;gap:1rem">
        @if ($searched)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem">
                <h1 style="font-size:1.5rem;font-weight:700">Advanced Search</h1>
                <x-filament::button color="gray" icon="heroicon-m-magnifying-glass" wire:click="newSearch">Start a New Search</x-filament::button>
            </div>
        @else
            <h1 style="font-size:1.75rem;font-weight:700;text-align:center">Who are you looking for?</h1>

            <x-filament::tabs>
                <x-filament::tabs.item icon="heroicon-m-sparkles" :active="$mode === 'ai'" wire:click="$set('mode', 'ai')">AI Search</x-filament::tabs.item>
                <x-filament::tabs.item icon="heroicon-m-adjustments-horizontal" :active="$mode === 'criteria'" wire:click="$set('mode', 'criteria')">Boolean &amp; Criteria</x-filament::tabs.item>
            </x-filament::tabs>
        @endif

        @if ($mode === 'ai' && ! $searched)
            <form wire:submit="aiSearch">
                <x-filament::section>
                    <textarea wire:model="description" rows="3" maxlength="1000" aria-label="Describe the candidates you're looking for" placeholder="Describe the candidates you're looking for…" style="width:100%;border:0;background:transparent;resize:vertical;outline:none"></textarea>
                    @error('description') <p style="color:rgb(220 38 38);font-size:.875rem">{{ $message }}</p> @enderror
                    <div style="display:flex;justify-content:flex-end">
                        <x-filament::button type="submit" icon="heroicon-m-sparkles" wire:target="aiSearch">Search</x-filament::button>
                    </div>
                </x-filament::section>
            </form>

            <div style="display:flex;flex-direction:column;gap:.5rem;align-items:flex-start">
                <strong>Start with an example</strong>
                @foreach (static::EXAMPLES as $index => $example)
                    <x-filament::link tag="button" color="gray" icon="heroicon-m-magnifying-glass" wire:click="useExample({{ $index }})" style="text-align:start">{{ $example }}</x-filament::link>
                @endforeach
            </div>
        @else
            @if ($searched && $readByAi !== null)
                <x-filament::section compact>
                    <p><strong>{{ $readByAi ? 'Read by AI' : 'Read by keyword rules (no AI used)' }}:</strong> “{{ $description }}”</p>
                    <p style="font-size:.875rem">Check the criteria below and change anything that is wrong.</p>
                </x-filament::section>
            @endif

            <form wire:submit="search" style="display:flex;flex-direction:column;gap:.75rem">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model="boolean" maxlength="500" aria-label="Boolean keywords" :placeholder="static::BOOLEAN_EXAMPLE" />
                </x-filament::input.wrapper>

                <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
                    {{ $this->skillsCriteria }}
                    {{ $this->locationCriteria }}
                    {{ $this->experienceCriteria }}
                    {{ $this->educationCriteria }}
                    {{ $this->detailsCriteria }}
                    {{ $this->salaryCriteria }}
                    {{ $this->atsCriteria }}
                    <x-filament::button type="submit" icon="heroicon-m-magnifying-glass" style="margin-inline-start:auto">Search</x-filament::button>
                </div>
            </form>
        @endif

        @if ($searched)
            {{ $this->table }}
        @else
            {{-- A table page leaves popups to its table, which is not on screen yet. --}}
            <x-filament-actions::modals />
        @endif
    </div>
</x-filament-panels::page>
