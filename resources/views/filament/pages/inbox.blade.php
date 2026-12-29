<x-filament-panels::page>
    @php
        $integrations = $this->integrations();
        $messages = $this->messages();
        $message = $this->selectedMessage();
    @endphp

    <x-filament::tabs label="Mail folders">
        @foreach (['inbox' => ['Inbox', 'heroicon-o-inbox'], 'sent' => ['Sent', 'heroicon-o-paper-airplane'], 'drafts' => ['Drafts', 'heroicon-o-document']] as $key => [$label, $icon])
            <x-filament::tabs.item :active="$folder === $key" :icon="$icon" wire:click="selectFolder('{{ $key }}')">{{ $label }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[22rem_1fr]">
        <x-filament::section>
            @forelse ($messages as $item)
                <button type="button" wire:key="message-{{ $item->id }}" wire:click="selectMessage({{ $item->id }})"
                    @class(['block w-full rounded-lg px-3 py-2 text-start', 'bg-primary-50 dark:bg-primary-500/10' => $message?->id === $item->id])>
                    <span class="block truncate text-sm font-semibold">{{ $item->subject ?: '(no subject)' }}</span>
                    <span class="block truncate text-xs text-gray-500">{{ $folder === 'inbox' ? $item->from_email : implode(', ', $item->to_emails ?? []) }} {{ $item->sent_at?->format('d M') }}</span>
                </button>
            @empty
                <x-filament::empty-state icon="heroicon-o-envelope"
                    :heading="$integrations->isEmpty() ? 'No email provider integrated yet' : 'Nothing here yet'"
                    :description="$integrations->isEmpty() ? 'Connect a mailbox under Settings > Integrations to write to candidates and contacts.' : ($folder === 'inbox' ? 'Mail from people on file appears here once your mailbox is connected.' : 'Compose an email to get started.')" />
            @endforelse
        </x-filament::section>

        <x-filament::section>
            @if ($message)
                <h3 class="text-lg font-semibold">{{ $message->subject ?: '(no subject)' }}</h3>
                <p class="mt-1 text-xs text-gray-500">
                    From {{ $message->from_email }} · To {{ implode(', ', $message->to_emails ?? []) }}
                    @if ($message->sent_at) · {{ $message->sent_at->format('d M Y H:i') }} @endif
                </p>
                <div class="prose prose-sm mt-4 max-w-none dark:prose-invert">{!! $this->safeBody($message) !!}</div>
                <div class="mt-6 flex gap-2">
                    @if ($message->folder === 'drafts')
                        <x-filament::button icon="heroicon-o-pencil-square" wire:click="mountAction('compose', { message: {{ $message->id }} })">Edit draft</x-filament::button>
                    @endif
                    @if ($message->folder === 'inbox')
                        <x-filament::button icon="heroicon-o-arrow-uturn-left" wire:click="mountAction('compose', { reply: {{ $message->id }} })">Reply</x-filament::button>
                    @endif
                    {{ ($this->deleteMessageAction)(['message' => $message->id]) }}
                </div>
            @else
                <p class="py-16 text-center text-sm text-gray-500">Select a message to read it</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
