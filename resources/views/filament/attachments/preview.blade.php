@php($preview = app(\App\Services\DocumentPreview::class)->describe($record))

@if ($preview['mode'] === 'pdf')
    <iframe src="{{ $preview['url'] }}" title="{{ $preview['name'] }}" class="h-[70vh] w-full rounded-lg"></iframe>
@elseif ($preview['mode'] === 'image')
    <img src="{{ $preview['url'] }}" alt="{{ $preview['name'] }}" class="mx-auto max-h-[70vh] rounded-lg">
@elseif ($preview['mode'] === 'audio')
    <audio controls src="{{ $preview['url'] }}" class="w-full"></audio>
@elseif ($preview['mode'] === 'docx' && $preview['text'])
    <x-filament::section heading="Text preview" description="Layout and images are not shown. Download the file for the full document." compact>
        <div class="max-h-[60vh] overflow-y-auto whitespace-pre-line text-sm">{{ $preview['text'] }}</div>
    </x-filament::section>
@else
    <x-filament::section compact>
        <p class="text-sm text-gray-500">
            {{ $preview['mode'] === 'missing' ? 'The file is no longer in storage.' : 'This file type cannot be previewed.' }}
        </p>
        @if ($preview['mode'] !== 'missing')
            <x-filament::link :href="$preview['url']" target="_blank" icon="heroicon-m-arrow-down-tray">Download {{ $preview['name'] }}</x-filament::link>
        @endif
    </x-filament::section>
@endif
