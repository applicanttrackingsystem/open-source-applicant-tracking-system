@php
    $account = auth()->user()->account;
    $suggested = \App\Support\Onboarding::STARTS[$account->setting('onboarding.start')] ?? null;
    $organization = mb_strtolower(\App\Support\Terminology::organization());
    $cards = [
        ['Create a candidate', "Let's start by creating your first candidate.", 'heroicon-o-identification', 'Create candidate', \App\Filament\Resources\Candidates\CandidateResource::getUrl('create')],
        ['Create a '.$organization, ucfirst($organization).' records group the jobs you hire for.', 'heroicon-o-building-office-2', 'Create '.$organization, \App\Filament\Resources\Organizations\OrganizationResource::getUrl('create')],
        ['Create a job', "A new position opened up? Let's add it to the job list.", 'heroicon-o-briefcase', 'Create job', \App\Filament\Resources\Jobs\JobResource::getUrl('create')],
    ];
@endphp

<div class="welcome">
    <h1>Hello {{ auth()->user()->displayName() }},</h1>
    <p class="welcome-sub">Here are three steps to get you started.</p>

    <div class="welcome-cards">
        @foreach ($cards as [$title, $text, $icon, $button, $url])
            <div class="welcome-card">
                <x-filament::icon :icon="$icon" class="welcome-icon" />
                <h2>{{ $title }}</h2>
                <p>{{ $text }}</p>
                <x-filament::button tag="a" :href="$url" icon="heroicon-m-plus">{{ $button }}</x-filament::button>
            </div>
        @endforeach
    </div>

    @if ($suggested && auth()->user()->isAdmin())
        <p>You chose to start with: <a class="onboarding-link" href="{{ url($suggested[2]) }}">{{ $suggested[0] }}</a></p>
    @endif

    <button type="button" class="onboarding-link" wire:click="dismissWelcome">Skip and go to my dashboard</button>
</div>
