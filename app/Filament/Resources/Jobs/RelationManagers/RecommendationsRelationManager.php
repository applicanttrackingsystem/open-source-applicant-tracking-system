<?php

namespace App\Filament\Resources\Jobs\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Services\JobRecommendations;
use App\Services\MatchService;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;

class RecommendationsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'matches';

    protected static ?string $title = 'Recommendations';

    protected string $view = 'filament.resources.jobs.recommendations';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->hasPermission('candidates.view');
    }

    public function add(int $candidateId): void
    {
        abort_unless((bool) auth()->user()?->hasPermission('matches.create'), 403);

        app(MatchService::class)->addToJob($candidateId, $this->getOwnerRecord());
        Notification::make()->title('Candidate added to the job')->success()->send();
    }

    protected function getViewData(): array
    {
        $service = app(JobRecommendations::class);
        $job = $this->getOwnerRecord()->refresh();

        return [
            'ready' => $service->isReady($job),
            'recommendations' => $service->isReady($job) ? $service->for($job) : collect(),
        ];
    }
}
