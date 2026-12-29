<?php

namespace App\Enums;

enum EmploymentStatus: string
{
    case Hired = 'hired';
    case Probation = 'probation';
    case Employed = 'employed';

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
