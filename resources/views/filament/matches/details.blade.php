<div class="space-y-3 text-sm">
    <div class="grid grid-cols-2 gap-3">
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">Candidate</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ $match->candidate?->full_name }}</p>
            <p class="text-gray-500">{{ $match->candidate?->email }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">Job</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ $match->job?->position_name }}</p>
            <p class="text-gray-500">{{ $match->job?->organization?->name }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">Stage</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ $match->stage?->name }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">AI score</p>
            <p class="font-semibold text-gray-900 dark:text-white">{{ $match->ai_score ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">Owner</p>
            <p class="text-gray-900 dark:text-white">{{ $match->owner?->display_name ?? '—' }}</p>
        </div>
        <div>
            <p class="text-xs uppercase tracking-wide text-gray-400">Added</p>
            <p class="text-gray-900 dark:text-white">{{ $match->created_at?->format('d M Y H:i') }}</p>
        </div>
    </div>
</div>
