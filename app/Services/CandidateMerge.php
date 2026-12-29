<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Contact;
use App\Models\JobMatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Finds records that look like one person and folds one into the other. */
class CandidateMerge
{
    /** @return array<int, array{reason: string, ids: array<int, int>}> keyed by candidate id */
    public function duplicates(): array
    {
        $all = Candidate::query()->get(['id', 'full_name', 'email', 'phone']);
        $rules = [
            'Same email' => fn (Candidate $c) => mb_strtolower(trim((string) $c->email)),
            'Same phone' => function (Candidate $c): string {
                $digits = preg_replace('/\D/', '', (string) $c->phone);

                return strlen($digits) >= 7 ? substr($digits, -10) : '';
            },
            'Same name' => fn (Candidate $c) => mb_strtolower((string) preg_replace('/\s+/', ' ', trim((string) $c->full_name))),
        ];
        $found = [];

        foreach ($rules as $reason => $key) {
            $all->groupBy($key)
                ->filter(fn (Collection $group, $value) => $value !== '' && $group->count() > 1)
                ->each(function (Collection $group) use (&$found, $reason): void {
                    foreach ($group as $candidate) {
                        $found[$candidate->id] ??= ['reason' => $reason, 'ids' => []];
                        $found[$candidate->id]['ids'] = array_values(array_unique([...$found[$candidate->id]['ids'], ...$group->pluck('id')->reject(fn ($id) => $id === $candidate->id)->all()]));
                    }
                });
        }

        return $found;
    }

    /** Everything on $other moves to $keep. $other goes to the archive, so a mistake can be looked into. */
    public function merge(Candidate $keep, Candidate $other): void
    {
        abort_if($keep->is($other) || $keep->account_id !== $other->account_id, 422);

        DB::transaction(function () use ($keep, $other): void {
            $jobs = $keep->matches()->withoutGlobalScope(JobMatch::CLIENT_SCOPE)->pluck('job_id')->all();
            $other->matches()->withoutGlobalScope(JobMatch::CLIENT_SCOPE)->whereNotIn('job_id', $jobs)->update(['candidate_id' => $keep->id]);
            $other->matches()->withoutGlobalScope(JobMatch::CLIENT_SCOPE)->delete();

            foreach (['experiences', 'educations', 'addresses', 'dependents', 'emergencyContacts', 'socialProfiles', 'smsMessages'] as $relation) {
                $other->{$relation}()->update(['candidate_id' => $keep->id]);
            }

            foreach (['notes', 'activities', 'attachments', 'emails', 'history'] as $relation) {
                $other->{$relation}()->update(['entity_id' => $keep->id]);
            }

            foreach (['skills', 'folders', 'tags'] as $relation) {
                $ids = $other->{$relation}()->pluck($other->{$relation}()->getRelated()->getQualifiedKeyName())->all();
                $keep->{$relation}()->syncWithoutDetaching($ids);
                $other->{$relation}()->detach($ids);
            }

            foreach (['referrals', 'vendor_submissions'] as $table) {
                // The same job may already be credited on the record that stays.
                $have = DB::table($table)->where('candidate_id', $keep->id)->pluck('job_id');
                DB::table($table)->where('candidate_id', $other->id)->whereNotIn('job_id', $have)->update(['candidate_id' => $keep->id]);
            }

            $type = $other->getMorphClass();
            $mine = DB::table('activity_participants')->where('participant_type', $type)->where('participant_id', $keep->id)->pluck('activity_id');
            DB::table('activity_participants')->where('participant_type', $type)->where('participant_id', $other->id)->whereIn('activity_id', $mine)->delete();
            DB::table('activity_participants')->where('participant_type', $type)->where('participant_id', $other->id)->update(['participant_id' => $keep->id]);
            Contact::query()->where('linked_candidate_id', $other->id)->update(['linked_candidate_id' => $keep->id]);

            foreach ($other->getAttributes() as $field => $value) {
                if (! in_array($field, ['id', 'account_id', 'reference', 'created_at', 'updated_at', 'deleted_at'], true) && blank($keep->getRawOriginal($field)) && filled($value)) {
                    $keep->setRawAttributes([$field => $value] + $keep->getAttributes());
                }
            }

            $keep->save();
            $other->delete();
        });
    }
}
