<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/** Draws initials here, so no name is sent to an avatar website. */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        return Avatar::url(Filament::getNameForDefaultAvatar($record));
    }
}
