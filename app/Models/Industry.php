<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Industry extends TenantModel
{
    protected $guarded = ['id'];

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }
}
