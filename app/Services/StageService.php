<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\OrganizationStageHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class StageService
{
    public function moveOrganization(Organization $organization, OrganizationStage $stage, ?User $actor = null): Organization
    {
        $actor ??= Auth::user();

        if ((int) $organization->stage_id === (int) $stage->id) {
            return $organization;
        }

        OrganizationStageHistory::query()->create([
            'organization_id' => $organization->id,
            'from_stage_id' => $organization->stage_id,
            'to_stage_id' => $stage->id,
            'changed_by' => $actor?->id ?? $organization->owner_id,
            'changed_at' => now(),
        ]);

        $organization->forceFill(['stage_id' => $stage->id])->save();

        HistoryLogger::log(
            $organization,
            'moved',
            sprintf(
                '%s moved %s from %s to %s',
                $actor?->displayName() ?? 'System',
                $organization->name,
                $organization->stage?->name ?? 'none',
                $stage->name,
            ),
            ['to_stage_id' => $stage->id],
            $actor,
        );

        return $organization;
    }
}
