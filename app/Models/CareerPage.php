<?php

namespace App\Models;

class CareerPage extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'theme_json' => 'array',
        ];
    }
}
