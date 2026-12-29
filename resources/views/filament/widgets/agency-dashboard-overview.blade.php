<x-filament-widgets::widget>
    @php($dashboard = $this->getDashboardData())
    <div class="grid gap-3 xl:grid-cols-2">
        <div class="space-y-3">
            <x-filament::section>
                <x-slot name="heading">Notifications</x-slot>
                <div class="flex min-h-36 flex-col items-center justify-center text-center">
                    @forelse ($dashboard['notifications'] as $notification)
                        <div class="w-full rounded-lg bg-gray-50 p-3 text-left text-sm dark:bg-gray-800">{{ data_get($notification->payload, 'message', 'New notification') }}</div>
                    @empty
                        <p class="font-semibold text-gray-800 dark:text-gray-100">You don't have any notifications.</p>
                        <p class="mt-2 max-w-md text-sm text-gray-500">Our alert system will let you know immediately once you receive a notification.</p>
                    @endforelse
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Recent actions</x-slot>
                <div class="space-y-5">
                    <div><p class="mb-2 text-sm font-semibold uppercase text-gray-600">Candidates</p><div class="grid grid-cols-2 gap-2">@forelse ($dashboard['recentCandidates'] as $candidate)<a href="{{ \App\Filament\Resources\Candidates\CandidateResource::getUrl('view', ['record' => $candidate]) }}" class="rounded-lg border border-gray-200 p-3 text-center text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800"><x-filament::avatar :src="$candidate->photo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($candidate->photo_path) : null" :alt="$candidate->full_name" /><span class="mt-2 block truncate text-primary-600">{{ $candidate->full_name }}</span></a>@empty<p class="text-sm text-gray-500">No candidates found.</p>@endforelse</div></div>
                    <div><p class="mb-2 text-sm font-semibold uppercase text-gray-600">Jobs</p><div class="grid grid-cols-2 gap-2">@forelse ($dashboard['recentJobs'] as $job)<a href="{{ \App\Filament\Resources\Jobs\JobResource::getUrl('view', ['record' => $job]) }}" class="rounded-lg border border-gray-200 p-3 text-center text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800"><span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-gray-400 text-xs font-bold text-white">{{ str($job->position_name)->substr(0, 3)->upper() }}</span><span class="mt-2 block truncate text-primary-600">{{ $job->position_name }}</span><span class="block truncate text-xs text-gray-500">{{ $job->organization?->name }}</span></a>@empty<p class="text-sm text-gray-500">No jobs found.</p>@endforelse</div></div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">My activities</x-slot>
                @forelse ($dashboard['activities'] as $activity)<div class="flex items-center justify-between border-b border-gray-100 py-3 text-sm last:border-0 dark:border-gray-800"><span>{{ $activity->title }}</span><span class="text-xs text-gray-500">{{ $activity->starts_at?->format('Y-m-d · H:i') }}</span></div>@empty<p class="py-6 text-sm text-gray-500">No activities yet.</p>@endforelse
            </x-filament::section>
        </div>

        <div class="space-y-3">
            <x-filament::section>
                <x-slot name="heading">Top performers</x-slot>
                <x-slot name="headerEnd"><div class="flex items-center gap-2"><x-filament::icon-button icon="heroicon-o-arrow-path" wire:click="refreshDashboard" label="Refresh" /><select wire:model.live="range" class="rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-800"><option value="today">Today</option><option value="last_week">Last week</option><option value="last_7_days">Last 7 days</option></select></div></x-slot>
                @foreach ([['placements',\App\Support\Terminology::placements()],['candidates','Candidates'],['jobs','Jobs'],['actions','Actions taken']] as [$key,$label])
                    <div class="mt-5"><div class="mb-2 flex items-center justify-between"><p class="text-sm font-semibold uppercase text-gray-600">{{ $label }}</p>@if (auth()->user()?->hasPermission('reports.view'))<a href="{{ \App\Filament\Pages\Reports\ReportLeaderboard::getUrl() }}" class="text-xs text-primary-600">View more</a>@endif</div><div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">@forelse ($dashboard['performers']->take(2) as $index => $performer)<div class="flex items-center justify-between {{ $index ? 'mt-3 border-t border-gray-100 pt-3 dark:border-gray-800' : '' }}"><span class="flex items-center gap-3"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-500 text-sm font-semibold text-white">{{ str($performer['name'])->substr(0, 1)->upper() }}</span><span><span class="block text-sm text-primary-600">{{ $performer['name'] }}</span><span class="block text-xs text-gray-500">{{ $performer[$key] }} {{ str($label)->lower() }}</span></span></span><span class="text-xs font-semibold text-gray-400">{{ $index + 1 }}st</span></div>@empty<p class="py-4 text-center text-sm text-gray-500">No users with {{ str($label)->lower() }} found.</p>@endforelse</div></div>
                @endforeach
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">My performance</x-slot>
                <p class="mb-3 text-sm font-semibold uppercase text-gray-600">My candidates</p>
                <div class="flex h-44 items-end justify-around gap-4 border-b border-gray-200 px-5 dark:border-gray-700">@foreach ($dashboard['performance'] as $label => $value)<div class="flex h-full flex-1 flex-col items-center justify-end gap-1"><span class="text-xs text-gray-500">{{ $value }}</span><div class="w-full rounded-t bg-blue-600" style="height: {{ max(4, min(100, $value * 35)) }}%"></div><span class="text-[10px] text-gray-500">{{ $label }}</span></div>@endforeach</div>
                <p class="mb-3 mt-6 text-sm font-semibold uppercase text-gray-600">My jobs</p><div class="flex items-center justify-center gap-8 py-6"><div class="flex h-28 w-28 items-center justify-center rounded-full bg-blue-600 text-2xl font-bold text-white">{{ $dashboard['jobs']->count() }}</div><div class="text-sm text-gray-600"><p><span class="mr-2 inline-block h-3 w-3 rounded-full bg-blue-600"></span>Active</p><p class="mt-2"><span class="mr-2 inline-block h-3 w-3 rounded-full bg-gray-300"></span>Inactive</p></div></div>
            </x-filament::section>
        </div>
    </div>
</x-filament-widgets::widget>
