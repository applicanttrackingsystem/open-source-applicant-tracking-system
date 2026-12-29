<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * A Workspace Setup page that lists links to the settings of one record type.
 */
abstract class CustomizationSection extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = null;

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}> title, description, icon, url
     */
    abstract protected function links(): array;

    protected function intro(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', CustomizationHub::getUrl() => 'Workspace Setup', static::getTitle()];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make($this->intro()),
            Grid::make(['default' => 1, 'md' => 2])->schema(
                collect($this->links())->map(fn (array $link) => Section::make($link[0])
                    ->description($link[1])
                    ->icon($link[2])
                    ->schema([
                        Actions::make([
                            Action::make(Str::slug($link[0]))->label('Open')->url($link[3])->button(),
                        ])->fullWidth(),
                    ])
                )->all()
            ),
        ]);
    }
}
