<?php

namespace App\Filament\Resources\Folders\Pages;

use App\Filament\Resources\Folders\FolderActions;
use App\Filament\Resources\Folders\FolderResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;

class ViewFolder extends ViewRecord
{
    protected static string $resource = FolderResource::class;

    /** The tab counts belong to this page, so it redraws when a tab changes them. */
    #[On('folder-changed')]
    public function refreshCounts(): void {}

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->description;
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                FolderActions::addCandidates(fn () => $this->getRecord()),
                FolderActions::share(fn () => $this->getRecord()),
                EditAction::make()->modalWidth('lg'),
                DeleteAction::make(),
            ])->icon('heroicon-o-ellipsis-vertical')->button()->outlined()->label('Actions'),
        ];
    }

    /** The folder's name and description are the heading, so no detail block is shown. */
    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getRelationManagersContentComponent()]);
    }
}
