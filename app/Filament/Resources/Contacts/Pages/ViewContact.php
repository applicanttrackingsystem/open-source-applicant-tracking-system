<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Guest\GuestActions;
use App\Filament\Resources\Candidates\Actions\ReachCandidate;
use App\Filament\Resources\Contacts\ContactActions;
use App\Filament\Resources\Contacts\ContactResource;
use App\Support\Options;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewContact extends ViewRecord
{
    protected static string $resource = ContactResource::class;

    public function getTitle(): string|Htmlable
    {
        $contact = $this->getRecord();

        return $contact->full_name.($contact->display_name !== $contact->full_name ? " ({$contact->display_name})" : '');
    }

    public function getSubheading(): ?string
    {
        return collect([$this->getRecord()->organization?->name, $this->getRecord()->email])->filter()->implode(' · ');
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Summary';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addNote')
                ->label('Add Note')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->outlined()
                ->visible(fn (): bool => ContactActions::mayEdit($this->getRecord()))
                ->schema([
                    Textarea::make('body')->label('Note')->required()->rows(4),
                    Select::make('visibility')->options(Options::visibilityOptions())->default('private')->required()->native(false),
                ])
                ->action(function (array $data): void {
                    $this->getRecord()->notes()->create($data + ['account_id' => auth()->user()->account_id, 'created_by' => auth()->id()]);
                    $this->redirect(ContactResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            ActionGroup::make([
                ContactActions::convertToGuest()->record(fn () => $this->getRecord()),
                GuestActions::send()->record(fn () => $this->getRecord()),
                GuestActions::link()->record(fn () => $this->getRecord()),
                ContactActions::linkCandidate()->record(fn () => $this->getRecord()),
                ReachCandidate::findEmail('contacts.edit')->record(fn () => $this->getRecord()),
                ContactActions::move()->record(fn () => $this->getRecord()),
                EditAction::make()->modalWidth('2xl'),
                DeleteAction::make()->successRedirectUrl(ContactResource::getUrl()),
            ])->icon('heroicon-o-ellipsis-vertical')->button()->outlined()->label('Actions'),
        ];
    }
}
