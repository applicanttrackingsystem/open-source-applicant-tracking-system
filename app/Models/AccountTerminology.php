<?php

namespace App\Models;

use App\Enums\TermKey;
use Illuminate\Database\Eloquent\Model;

class AccountTerminology extends Model
{
    protected $table = 'account_terminology';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'term_key' => TermKey::class,
        ];
    }
}
