<?php

namespace App\Filament\Resources\Placements\Pages;

use App\Filament\Resources\Placements\PlacementResource;
use App\Support\Terminology;
use Filament\Resources\Pages\ListRecords;

class ListPlacements extends ListRecords
{
    protected static string $resource = PlacementResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getTitle(): string
    {
        return Terminology::placements();
    }

    /** Each system type has its own default columns, so it remembers its own choice. */
    public function getTableColumnsSessionKey(): string
    {
        return parent::getTableColumnsSessionKey().(Terminology::isAgency() ? '' : '_company');
    }
}
