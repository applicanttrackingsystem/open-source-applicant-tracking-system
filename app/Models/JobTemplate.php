<?php

namespace App\Models;

class JobTemplate extends TenantModel
{
    protected function casts(): array
    {
        return [
            'template_json' => 'array',
        ];
    }
}
