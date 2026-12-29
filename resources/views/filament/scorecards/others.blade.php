<div class="space-y-2 text-sm">
    @forelse ($cards as $card)
        <p><strong>{{ $card->user?->displayName() }}</strong>: {{ $card->average() }} / 5, {{ \App\Models\Scorecard::RECOMMENDATIONS[$card->recommendation] ?? $card->recommendation }}@if ($card->comment) — {{ $card->comment }}@endif</p>
    @empty
        <p class="text-gray-500">Scores from colleagues appear after you save your own.</p>
    @endforelse
</div>
