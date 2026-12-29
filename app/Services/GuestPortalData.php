<?php

namespace App\Services;

use App\Enums\GuestStatus;
use App\Models\Contact;
use App\Models\Job;
use Illuminate\Support\Collection;

/**
 * What one guest may see. Guests are not signed in, so the account scope is
 * inactive and every query names the account and client itself.
 */
class GuestPortalData
{
    public function contact(int $id): Contact
    {
        $contact = Contact::query()->withoutGlobalScope('account')->findOrFail($id);
        abort_unless(in_array($contact->guest_status, [GuestStatus::Invited, GuestStatus::Active], true), 403);

        return $contact;
    }

    public function jobs(Contact $contact): Collection
    {
        $access = $contact->guestAccess()->get();

        if ($access->isEmpty()) {
            return collect();
        }

        $everyJob = $access->contains(fn ($row) => $row->access_level === 'all');

        return Job::query()->withoutGlobalScope('account')
            ->where('account_id', $contact->account_id)
            ->where('organization_id', $contact->organization_id)
            ->where('is_archived', false)
            ->when(! $everyJob, fn ($query) => $query->whereKey($access->pluck('job_id')->filter()->all()))
            ->with([
                'matches' => fn ($query) => $query->withoutGlobalScope('account')->where('is_dropped', false),
                'matches.stage',
                'matches.candidate' => fn ($query) => $query->withoutGlobalScope('account'),
                'matches.candidate.notes' => fn ($query) => $query->withoutGlobalScope('account')->where('visibility', 'public'),
                'matches.candidate.attachments',
            ])
            ->orderBy('position_name')
            ->get();
    }
}
