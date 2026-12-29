<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger">
        <x-filament::icon-button icon="heroicon-o-clock" size="lg" label="Recently visited" />
    </x-slot>

    <x-filament::dropdown.list>
        @forelse ($visits as $visit)
            <x-filament::dropdown.list.item :href="$visit['url']" tag="a">
                {{ $visit['label'] }} · {{ ucfirst($visit['type']) }}
            </x-filament::dropdown.list.item>
        @empty
            <x-filament::dropdown.list.item tag="span">
                Nothing opened yet
            </x-filament::dropdown.list.item>
        @endforelse
    </x-filament::dropdown.list>
</x-filament::dropdown>
