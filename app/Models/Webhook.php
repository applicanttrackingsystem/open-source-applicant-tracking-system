<?php

namespace App\Models;

class Webhook extends TenantModel
{
    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['events' => 'array', 'is_active' => 'boolean', 'secret' => 'encrypted', 'last_sent_at' => 'datetime'];
    }
}
