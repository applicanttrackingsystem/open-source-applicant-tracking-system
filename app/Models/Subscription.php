<?php

namespace App\Models;

class Subscription extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['current_period_end' => 'datetime'];
    }
}
