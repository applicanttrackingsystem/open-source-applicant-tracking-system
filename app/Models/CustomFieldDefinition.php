<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomFieldDefinition extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'show_on_creation_form' => 'boolean',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(CustomFieldOption::class, 'definition_id')->orderBy('sort_order');
    }
}
