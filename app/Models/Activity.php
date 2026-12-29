<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\LogsToEntityHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Activity extends Model
{
    use BelongsToAccount, LogsToEntityHistory;

    protected function historyLabel(): string
    {
        return 'activity "'.$this->title.'"';
    }

    /**
     * @return array<string, string>
     */
    protected function historyChangedMessages(): array
    {
        return ['status' => 'marked activity "'.$this->title.'" as '.$this->status];
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'duration_minutes' => 'integer',
            'is_visible_to_guests' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'activity_assignees');
    }

    public function attendeeCandidates(): MorphToMany
    {
        return $this->morphedByMany(Candidate::class, 'participant', 'activity_participants', 'activity_id', 'participant_id');
    }

    public function attendeeContacts(): MorphToMany
    {
        return $this->morphedByMany(Contact::class, 'participant', 'activity_participants', 'activity_id', 'participant_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
