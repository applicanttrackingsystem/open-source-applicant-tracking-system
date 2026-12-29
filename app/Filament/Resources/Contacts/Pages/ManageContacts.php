<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Enums\GuestStatus;
use App\Filament\Resources\Contacts\ContactResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageContacts extends ManageRecords
{
    protected static string $resource = ContactResource::class;

    protected static ?string $title = 'Contacts and Guests';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'contacts' => Tab::make('Contacts')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('guest_status', GuestStatus::NotConverted->value)),
            'guests' => Tab::make('Guests')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('guest_status', '!=', GuestStatus::NotConverted->value)),
        ];
    }
}
