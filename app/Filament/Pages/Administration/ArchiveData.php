<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Resources\Administration\Archive\Candidates\ArchivedCandidatesResource;
use App\Filament\Resources\Administration\Archive\Contacts\ArchivedContactsResource;
use App\Filament\Resources\Administration\Archive\Jobs\ArchivedJobsResource;
use App\Filament\Resources\Administration\Archive\Organizations\ArchivedOrganizationsResource;
use App\Filament\Support\AdministrationOnly;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class ArchiveData extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Archived data';

    protected static ?string $slug = 'administration/archive-data';

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Archived data'];
    }

    public function content(Schema $schema): Schema
    {
        $items = [
            ['Candidates', ArchivedCandidatesResource::getUrl()],
            ['Jobs', ArchivedJobsResource::getUrl()],
            [Terminology::organizations(), ArchivedOrganizationsResource::getUrl()],
            ['Contacts', ArchivedContactsResource::getUrl()],
        ];

        return $schema->components([
            Text::make('Restore archived records or remove them for good.'),
            Grid::make(['default' => 1, 'md' => 2])->schema(
                collect($items)->map(fn (array $item) => Section::make($item[0])
                    ->icon('heroicon-o-archive-box')
                    ->schema([Actions::make([Action::make('open_'.str($item[0])->slug())->label('Open')->url($item[1])->button()])->fullWidth()])
                )->all()
            ),
        ]);
    }
}
