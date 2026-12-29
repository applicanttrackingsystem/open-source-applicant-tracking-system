<?php

namespace App\Filament\Guest;

use App\Enums\GuestStatus;
use App\Services\GuestPortalData;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The page a guest reaches from the signed link. Read only. */
class GuestPortal extends Component
{
    #[Locked]
    public int $contactId;

    public function boot(): void
    {
        FilamentColor::register(['primary' => Color::Blue]);
    }

    public function mount(int $contact): void
    {
        $this->contactId = $contact;
        $record = app(GuestPortalData::class)->contact($contact);

        if ($record->guest_status === GuestStatus::Invited) {
            $record->update(['guest_status' => GuestStatus::Active]);
        }

        $record->guestAccess()->update(['last_login_at' => now()]);
    }

    public function render(GuestPortalData $data): View
    {
        $contact = $data->contact($this->contactId);
        $access = $contact->guestAccess()->get();

        return view('filament.guest.portal', [
            'contact' => $contact,
            'jobs' => $data->jobs($contact),
            'showNotes' => $access->contains(fn ($row) => $row->can_see_notes),
            'showFiles' => $access->contains(fn ($row) => $row->can_see_attachments),
        ])->layout('filament.career.layout', ['company' => $contact->account->name, 'heading' => 'Guest access']);
    }
}
