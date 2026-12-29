<?php

namespace App\Filament\Support;

trait AdminRoleOnly
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }
}
