@php
    $screen = $this->currentStep();
    $number = ['system_type' => 1, 'start' => 2, 'role' => 3, 'experience' => 4][$screen] ?? null;
@endphp

<div class="onboarding">
    <aside class="onboarding-brand">
        <div class="onboarding-logo">Open ATS</div>
        <div class="onboarding-pitch">
            <x-filament::icon icon="heroicon-o-rocket-launch" class="onboarding-rocket" />
            <p class="onboarding-pitch-title">Set up your hiring workspace</p>
            <p>A few quick questions, then you are ready to recruit.</p>
        </div>
    </aside>

    <main class="onboarding-main">
        <form class="onboarding-form" wire:submit="{{ $screen === 'experience' ? 'finish' : ($screen === 'invite' ? 'invite' : 'next') }}">
            @if ($number)
                <p class="onboarding-count">{{ $number }} / 4</p>
            @endif

            @if ($screen === 'system_type')
                <h1>Choose your system type *</h1>
                <p class="onboarding-hint">This sets the words and tools you see. You can change it later in Account settings.</p>
                <div class="onboarding-list">
                    @foreach (\App\Support\Onboarding::SYSTEM_TYPES as $value => [$label, $description])
                        <label class="onboarding-option" wire:key="type-{{ $value }}">
                            <input type="radio" wire:model="systemType" value="{{ $value }}">
                            <span>{{ $label }}<small>{{ $description }}</small></span>
                        </label>
                    @endforeach
                </div>
                @error('systemType') <p class="onboarding-error">{{ $message }}</p> @enderror
            @elseif ($screen === 'start')
                <h1>Select where you want to start *</h1>
                <p class="onboarding-hint">Your choice shapes your first steps. You still have access to every feature.</p>
                <div class="onboarding-list">
                    @foreach (\App\Support\Onboarding::STARTS as $value => [$label, $description])
                        <label class="onboarding-option" wire:key="start-{{ $value }}">
                            <input type="radio" wire:model="start" value="{{ $value }}">
                            <span>{{ $label }}<small>{{ $description }}</small></span>
                        </label>
                    @endforeach
                </div>
                @error('start') <p class="onboarding-error">{{ $message }}</p> @enderror
            @elseif ($screen === 'role')
                <h1>Your current role *</h1>
                <p class="onboarding-hint">Pick the option that best describes you.</p>
                <div class="onboarding-chips">
                    @foreach (\App\Support\Onboarding::ROLES as $value)
                        <label class="onboarding-option" wire:key="role-{{ $value }}">
                            <input type="radio" wire:model="role" value="{{ $value }}"> <span>{{ $value }}</span>
                        </label>
                    @endforeach
                </div>
                @error('role') <p class="onboarding-error">{{ $message }}</p> @enderror
            @elseif ($screen === 'invite')
                <h1>Invite team members</h1>
                <p class="onboarding-hint">Colleagues join as Recruiters and get an email to set their password.</p>
                <div class="onboarding-list">
                    @foreach ($emails as $index => $email)
                        <div wire:key="email-{{ $index }}">
                            <input type="email" class="onboarding-input" wire:model="emails.{{ $index }}" placeholder="Email address" aria-label="Email address {{ $index + 1 }}">
                            @error('emails.'.$index) <p class="onboarding-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                @if (count($emails) < 10)
                    <button type="button" class="onboarding-link" wire:click="addEmail">+ Invite another member</button>
                @endif
            @else
                <h1>Previous recruitment software experience *</h1>
                <p class="onboarding-hint">Have you used other platforms before?</p>
                <div class="onboarding-chips">
                    @foreach (\App\Support\Onboarding::EXPERIENCE as $value)
                        <label class="onboarding-option" wire:key="experience-{{ $value }}">
                            <input type="radio" wire:model="experience" value="{{ $value }}"> <span>{{ $value }}</span>
                        </label>
                    @endforeach
                </div>
                @error('experience') <p class="onboarding-error">{{ $message }}</p> @enderror

                <h1>How did you hear about us? *</h1>
                <p class="onboarding-hint">It helps us improve and support you better.</p>
                <div class="onboarding-chips">
                    @foreach (\App\Support\Onboarding::SOURCES as $value)
                        <label class="onboarding-option" wire:key="source-{{ $value }}">
                            <input type="radio" wire:model="source" value="{{ $value }}"> <span>{{ $value }}</span>
                        </label>
                    @endforeach
                </div>
                @error('source') <p class="onboarding-error">{{ $message }}</p> @enderror
            @endif

            <div class="onboarding-actions">
                <x-filament::button type="submit" wire:loading.attr="disabled">
                    {{ $screen === 'experience' ? "Let's get started" : ($screen === 'invite' ? 'Invite team members' : 'Continue') }}
                </x-filament::button>
                @if ($screen === 'invite')
                    <x-filament::button color="gray" wire:click="skipInvite">I'll do it later</x-filament::button>
                @endif
                @if ($step > 0)
                    <button type="button" class="onboarding-link" wire:click="back">Back</button>
                @endif
            </div>
        </form>
    </main>

    @livewire(\Filament\Livewire\Notifications::class)
</div>
