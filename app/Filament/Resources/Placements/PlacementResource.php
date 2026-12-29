<?php

namespace App\Filament\Resources\Placements;

use App\Filament\Resources\Placements\Pages\ListPlacements;
use App\Filament\Resources\Placements\Tables\PlacementsTable;
use App\Models\JobMatch;
use App\Support\FeatureFlags;
use App\Support\Terminology;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlacementResource extends Resource
{
    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('employment') && (bool) auth()->user()?->hasPermission('candidates.view');
    }

    protected static ?string $model = JobMatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'employees';

    public static function getNavigationLabel(): string
    {
        return Terminology::placements();
    }

    public static function getModelLabel(): string
    {
        return Terminology::placement();
    }

    public static function getPluralModelLabel(): string
    {
        return Terminology::placements();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return PlacementsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlacements::route('/'),
        ];
    }
}
