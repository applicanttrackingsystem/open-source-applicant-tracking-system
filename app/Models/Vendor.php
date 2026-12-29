<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** An outside agency that proposes candidates for the jobs it was given. */
class Vendor extends TenantModel
{
    protected $hidden = ['portal_key'];

    protected static function booted(): void
    {
        static::creating(fn (Vendor $vendor) => $vendor->portal_key ??= Str::random(40));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'fee_percent' => 'decimal:2', 'portal_key' => 'encrypted'];
    }

    public function link(): string
    {
        return route('vendor.portal', ['vendor' => $this->id, 'key' => $this->portal_key]);
    }

    public function jobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'job_vendor');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(VendorSubmission::class);
    }
}
