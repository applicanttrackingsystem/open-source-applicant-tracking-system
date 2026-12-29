<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Filament\Pages\Copilot;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Services\StageService;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrganization extends ViewRecord
{
    protected static string $resource = OrganizationResource::class;

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function headerInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getRecord())
            ->components([
                Section::make()->schema([
                    Flex::make([
                        TextEntry::make('initials')
                            ->hiddenLabel()
                            ->state(fn (Organization $record): string => strtoupper(mb_substr($record->name, 0, 2)))
                            ->badge()
                            ->color('primary')
                            ->size(TextSize::Large)
                            ->grow(false),
                        Grid::make(1)->gap(false)->schema([
                            TextEntry::make('name')->hiddenLabel()->weight('bold')->size(TextSize::Large),
                            Flex::make([
                                TextEntry::make('visibility')->hiddenLabel()->badge()->grow(false),
                                TextEntry::make('owner.display_name')->hiddenLabel()->badge()->color('gray')->icon('heroicon-m-user')->placeholder('No owner')->grow(false),
                                TextEntry::make('stage.name')->hiddenLabel()->badge()->color('success')->placeholder('')->visible(fn () => Terminology::isAgency())->grow(false),
                            ]),
                        ]),
                        Actions::make([
                            Action::make('askAI')
                                ->label('Ask AI')
                                ->icon('heroicon-o-sparkles')
                                ->url(fn (Organization $record): string => Copilot::getUrl(['organization' => $record->id])),
                            ActionGroup::make($this->getMoreActions())
                                ->label('More Options')
                                ->icon('heroicon-o-ellipsis-vertical'),
                        ])->grow(false),
                    ])->from('md'),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('headerInfolist'),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getTabComponents(): array
    {
        $record = $this->getRecord();

        return array_filter([
            0 => $this->getRelationManagerTabComponent(0)?->label('Jobs')->icon('heroicon-o-briefcase')->badge($record->jobs()->count())->badgeColor('success'),
            '' => $this->getContentTabComponent()->label('Summary')->icon('heroicon-o-building-office-2'),
            2 => $this->getRelationManagerTabComponent(2)?->label('Activities')->icon('heroicon-o-calendar-days'),
            3 => $this->getRelationManagerTabComponent(3)?->label('Notes')->icon('heroicon-o-pencil-square'),
            4 => $this->getRelationManagerTabComponent(4)?->label('Attachments')->icon('heroicon-o-paper-clip'),
            5 => $this->getRelationManagerTabComponent(5)?->label('Team')->icon('heroicon-o-user-group')->badge($record->team()->count())->badgeColor('success'),
            6 => $this->getRelationManagerTabComponent(6)?->label('Guests')->icon('heroicon-o-users'),
            1 => $this->getRelationManagerTabComponent(1)?->label('Contacts')->icon('heroicon-o-identification')->badge($record->contacts()->count())->badgeColor('success'),
            7 => $this->getRelationManagerTabComponent(7)?->label('History')->icon('heroicon-o-clock'),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getMoreActions(): array
    {
        return [
            Action::make('addJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.create'))
                ->label('Add Job')
                ->icon('heroicon-o-plus')
                ->url(fn () => JobResource::getUrl('create', ['organization_id' => $this->getRecord()->id])),
            Action::make('edit')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.edit'))
                ->label('Edit')
                ->icon('heroicon-o-pencil-square')
                ->url(fn () => OrganizationResource::getUrl('edit', ['record' => $this->getRecord()])),
            Action::make('moveStage')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.edit'))
                ->label('Move Stage')
                ->icon('heroicon-o-arrow-right-circle')
                ->visible(fn () => Terminology::isAgency())
                ->form([
                    Select::make('stage_id')
                        ->label('Stage')
                        ->options(fn () => OrganizationStage::query()->orderBy('position')->pluck('name', 'id'))
                        ->default(fn () => $this->getRecord()->stage_id)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $stage = OrganizationStage::query()->findOrFail($data['stage_id']);
                    app(StageService::class)->moveOrganization($this->getRecord(), $stage);
                    $this->refreshFormData(['stage_id']);
                }),
            Action::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.edit'))
                ->label('Archive')
                ->icon('heroicon-o-archive-box')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $this->getRecord()->forceFill(['is_archived' => true])->save();
                    $this->redirect(OrganizationResource::getUrl('index'));
                }),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
