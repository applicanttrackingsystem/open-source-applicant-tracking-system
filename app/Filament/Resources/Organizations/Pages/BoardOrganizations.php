<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Support\ViewSwitch;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Services\StageService;
use App\Support\Terminology;
use Asignua\FilamentKanban\Pages\KanbanResourcePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BoardOrganizations extends KanbanResourcePage
{
    protected static string $resource = OrganizationResource::class;

    public static function canAccess(array $parameters = []): bool
    {
        return Terminology::isAgency() && parent::canAccess($parameters);
    }

    protected static string $recordTitleAttribute = 'name';

    protected static string $recordStatusAttribute = 'stage_id';

    protected static ?string $title = null;

    public function getTitle(): string
    {
        return Terminology::organizations().' board';
    }

    protected function statuses(): Collection
    {
        return OrganizationStage::query()->orderBy('position')->get()->map(fn (OrganizationStage $stage): array => [
            'id' => (string) $stage->id,
            'value' => $stage->id,
            'title' => $stage->name,
        ]);
    }

    protected function modifyRecordsQuery(Builder $query): Builder
    {
        return $query->where('is_archived', false)->with(['industry', 'owner', 'stage']);
    }

    protected function onStatusChanged(int|string $recordId, string $status, array $fromOrderedIds, array $toOrderedIds): void
    {
        $organization = Organization::query()->findOrFail($recordId);
        abort_unless(OrganizationResource::canEdit($organization), 403);
        $stage = OrganizationStage::query()->findOrFail((int) $status);

        app(StageService::class)->moveOrganization($organization, $stage);
    }

    protected function getHeaderActions(): array
    {
        return ViewSwitch::actions(OrganizationResource::class, 'board');
    }
}
