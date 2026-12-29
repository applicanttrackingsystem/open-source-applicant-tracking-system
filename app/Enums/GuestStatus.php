<?php

namespace App\Enums;

enum GuestStatus: string
{
    case NotConverted = 'not_converted';
    case Invited = 'invited';
    case Active = 'active';
    case Disabled = 'disabled';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Invited => 'info',
            self::Disabled => 'danger',
            self::NotConverted => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
