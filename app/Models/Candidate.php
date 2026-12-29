<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasEntityRelations;
use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use BelongsToAccount, HasEntityRelations, HasReference, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'graduation_date' => 'date',
            'years_of_experience' => 'integer',
            'notice_period' => 'integer',
            'current_salary' => 'decimal:2',
            'expected_salary' => 'decimal:2',
            'nationalities' => 'array',
            'languages' => 'array',
            'is_internal' => 'boolean',
            'gdpr_consent_date' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(CandidateExperience::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(CandidateEducation::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skills')->withPivot('rating');
    }

    public function folders(): BelongsToMany
    {
        return $this->belongsToMany(Folder::class, 'folder_candidates')->withPivot('added_at');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'taggables', 'entity_id', 'tag_id')
            ->where('tags.entity_type', 'candidate');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CandidateAddress::class);
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(CandidateDependent::class);
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(CandidateEmergencyContact::class);
    }

    public function socialProfiles(): HasMany
    {
        return $this->hasMany(CandidateSocialProfile::class);
    }

    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(JobMatch::class);
    }

    public function jobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'matches')
            ->withPivot(['stage_id', 'is_dropped', 'ai_score', 'hired_at', 'employment_status'])
            ->withTimestamps();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->full_name)) ?: [];

        return strtoupper(collect($parts)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) ?: '?';
    }
}
