<?php

namespace App\Models;

class SavedView extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'filter_json' => 'array',
            'column_json' => 'array',
            'shared_with' => 'array',
            'is_favorite' => 'boolean',
        ];
    }
}
