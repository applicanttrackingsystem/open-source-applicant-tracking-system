<?php

namespace App\Enums;

enum KeyStage: string
{
    case None = 'none';
    case Submitted = 'submitted';
    case Interview = 'interview';
    case Offer = 'offer';
    case Placed = 'placed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
