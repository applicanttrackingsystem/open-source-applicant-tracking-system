<?php

namespace App\Filament\Support;

use Illuminate\Support\Facades\Gate;

/**
 * A tab on a record changes that record, so someone who may not edit the record
 * gets the tab without its add, edit and delete buttons.
 */
trait ReadOnlyUnlessEditable
{
    public function isReadOnly(): bool
    {
        return ! Gate::allows('update', $this->getOwnerRecord());
    }
}
