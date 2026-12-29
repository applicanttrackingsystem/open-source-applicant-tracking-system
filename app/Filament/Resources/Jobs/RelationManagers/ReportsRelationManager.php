<?php

namespace App\Filament\Resources\Jobs\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;

class ReportsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'matches';

    protected static ?string $title = 'Reports';

    protected string $view = 'filament.resources.jobs.reports';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->hasPermission('matches.view');
    }

    protected function getViewData(): array
    {
        $job = $this->getOwnerRecord();
        $matches = $job->matches()->with(['candidate', 'stage'])->get();
        $active = $matches->where('is_dropped', false);

        return [
            'totals' => [
                'Candidates in pipeline' => $active->whereNull('hired_at')->count(),
                'Candidates hired' => $matches->whereNotNull('hired_at')->count(),
                'Candidates dropped' => $matches->where('is_dropped', true)->count(),
                'Added in last 30 days' => $matches->where('created_at', '>=', now()->subDays(30))->count(),
            ],
            'total' => $matches->count(),
            'sources' => $matches->countBy(fn ($match) => $match->candidate?->source ?: 'Not recorded')->sortDesc(),
            'stages' => $job->stages()->sortBy('position')->mapWithKeys(fn ($stage) => [$stage->name => $active->where('stage_id', $stage->id)->count()]),
        ];
    }
}
