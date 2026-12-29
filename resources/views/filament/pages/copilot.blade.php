@php
    $conversation = $this->conversation();
    $recent = $this->conversations()->limit(20)->get();
    $skills = \App\Models\CopilotSkill::query()->orderBy('name')->get();
    $skill = $this->skill();
    $ai = app(\App\Services\CopilotService::class)->config();
    $usesModel = $ai !== null;
@endphp

<x-filament-panels::page>
    <div class="copilot">
        <aside class="copilot-side">
            <p class="copilot-title"><x-filament::icon icon="heroicon-o-sparkles" class="copilot-title-icon" /> Copilot</p>
            <button type="button" wire:click="startNew" @class(['copilot-nav', 'is-active' => $tab === 'chat' && ! $conversationId])>
                <x-filament::icon icon="heroicon-o-plus-circle" /> New chat
            </button>
            <button type="button" wire:click="$set('tab', 'skills')" @class(['copilot-nav', 'is-active' => $tab === 'skills'])>
                <x-filament::icon icon="heroicon-o-document-text" /> Skills
            </button>

            <p class="copilot-label">Recent chats</p>
            @forelse ($recent as $item)
                <div class="copilot-chat" wire:key="chat-{{ $item->id }}">
                    <button type="button" wire:click="openConversation({{ $item->id }})" @class(['copilot-nav', 'is-active' => $tab === 'chat' && $conversationId === $item->id])>
                        <span class="truncate">{{ $item->title }}</span>
                    </button>
                    {{ ($this->deleteChatAction)(['chat' => $item->id]) }}
                </div>
            @empty
                <div class="copilot-empty">
                    <x-filament::icon icon="heroicon-o-chat-bubble-left-right" />
                    <p>No chats yet</p>
                    <small>Start a conversation about a candidate or a job.</small>
                </div>
            @endforelse
        </aside>

        <div class="copilot-main">
            @if ($tab === 'skills')
                @if ($skills->isEmpty())
                    <x-filament::empty-state icon="heroicon-o-puzzle-piece" heading="Create your first skill" description="Skills are reusable instructions that tell Copilot how to do a specific task.">
                        <x-slot name="footer">{{ $this->createSkillAction }}</x-slot>
                    </x-filament::empty-state>
                @else
                    <div class="copilot-column">
                        <div>{{ $this->createSkillAction }}</div>
                        @foreach ($skills as $item)
                            <x-filament::section :heading="$item->name" wire:key="skill-{{ $item->id }}" compact>
                                <p class="text-sm whitespace-pre-line">{{ str($item->instructions)->limit(200) }}</p>
                                <div class="copilot-row">
                                    <x-filament::button size="sm" wire:click="useSkill({{ $item->id }})">Use</x-filament::button>
                                    @if ($this->canManageSkill($item))
                                        {{ ($this->editSkillAction)(['skill' => $item->id]) }}
                                        {{ ($this->deleteSkillAction)(['skill' => $item->id]) }}
                                    @endif
                                </div>
                            </x-filament::section>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="copilot-column">
                    @if ($conversation)
                        @foreach ($conversation->messages as $item)
                            <div wire:key="message-{{ $item->id }}" @class(['copilot-bubble', 'is-user' => $item->role === 'user'])>{{ $item->content }}@foreach ($this->mentions($item->mentions) as $key)<span class="copilot-chip">{{ $this->recordLabel($key) }}</span>@endforeach</div>
                            @if ($item->role === 'assistant')
                                <div class="copilot-tools" wire:key="tools-{{ $item->id }}">
                                    <x-filament::icon-button icon="heroicon-o-clipboard" color="gray" label="Copy" x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($item->content) }})" />
                                    @if ($loop->last)
                                        <x-filament::icon-button icon="heroicon-o-arrow-path" color="gray" label="Regenerate" wire:click="regenerate" wire:loading.attr="disabled" />
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    @else
                        <h1 class="copilot-hero"><x-filament::icon icon="heroicon-o-sparkles" class="copilot-title-icon" /> Copilot</h1>
                    @endif

                    <form wire:submit="send" class="copilot-box" x-data="{ busy: false }">
                        @if ($attached)
                            <div class="copilot-chips">
                                @foreach ($attached as $key)
                                    <button type="button" class="copilot-chip" wire:key="attached-{{ $key }}" wire:click="detach('{{ $key }}')" title="Remove">{{ $this->recordLabel($key) }} ×</button>
                                @endforeach
                            </div>
                        @endif
                        <textarea wire:model="message" rows="3" maxlength="4000" aria-label="Ask Copilot" placeholder="How can I help you today, {{ auth()->user()->displayName() }}?" x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); if (! busy) { busy = true; $wire.send().finally(() => busy = false) } }"></textarea>
                        <div class="copilot-row">
                            {{ $this->attachAction }}
                            <x-filament::dropdown placement="bottom-start">
                                <x-slot name="trigger">
                                    <x-filament::button color="gray" size="sm" icon="heroicon-o-document-text">{{ $skill?->name ?? 'Skills' }}</x-filament::button>
                                </x-slot>
                                <x-filament::dropdown.list>
                                    <x-filament::dropdown.list.item icon="heroicon-o-plus" wire:click="mountAction('createSkill')" x-on:click="close">New skill</x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item wire:click="useSkill(null)" x-on:click="close">No skill</x-filament::dropdown.list.item>
                                    @foreach ($skills as $item)
                                        <x-filament::dropdown.list.item wire:click="useSkill({{ $item->id }})" x-on:click="close">{{ $item->name }}</x-filament::dropdown.list.item>
                                    @endforeach
                                </x-filament::dropdown.list>
                            </x-filament::dropdown>
                            <span class="copilot-model">{{ $usesModel ? ($ai['model'] ?: \App\Support\AiSettings::PROVIDERS[$ai['provider']] ?? $ai['provider']) : 'Database answers only' }}</span>
                            <x-filament::icon-button type="submit" icon="heroicon-o-paper-airplane" label="Send" wire:loading.attr="disabled" />
                        </div>
                    </form>
                    <p class="copilot-note" role="status" wire:loading.delay wire:target="send, regenerate">Copilot is thinking…</p>
                    @error('message') <p class="onboarding-error">{{ $message }}</p> @enderror
                    <p class="copilot-note">{{ $usesModel ? 'Beta version, results may be incomplete.' : 'No AI provider set, so only counts and candidate search work.' }}</p>

                    @if (\App\Filament\Pages\Administration\AiSettingsPage::canAccess())
                        <div class="copilot-note"><x-filament::link :href="\App\Filament\Pages\Administration\AiSettingsPage::getUrl()" icon="heroicon-o-cog-6-tooth">AI settings</x-filament::link></div>
                    @endif

                    @unless ($conversation)
                        <div class="copilot-cards">
                            @foreach (\App\Filament\Pages\Copilot::SUGGESTIONS as $index => [$title, $text, $icon])
                                <button type="button" class="copilot-card" wire:click="suggest({{ $index }})">
                                    <x-filament::icon :icon="$icon" />
                                    <span>{{ $title }}<small>{{ $text }}</small></span>
                                </button>
                            @endforeach
                        </div>
                    @endunless
                    <div class="copilot-note">{{ $this->helpAction }}</div>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
