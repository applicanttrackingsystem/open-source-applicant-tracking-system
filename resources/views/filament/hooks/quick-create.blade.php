<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger">
        <x-filament::icon-button icon="heroicon-o-plus-circle" size="lg" label="Quick create" />
    </x-slot>

    <x-filament::dropdown.list>
        @foreach ($items as $item)
            <x-filament::dropdown.list.item :href="$item['url']" :icon="$item['icon']" tag="a">
                {{ $item['label'] }}
            </x-filament::dropdown.list.item>
        @endforeach
    </x-filament::dropdown.list>
</x-filament::dropdown>
