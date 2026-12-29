<?php

namespace App\Filament\Support;

/**
 * Pages under Administration change the whole account, so a login is not enough.
 */
trait AdministrationOnly
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('administration.edit');
    }
}
