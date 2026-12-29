<?php

namespace App\Filament\Resources\Matches;

use App\Filament\Resources\Matches\Pages\ListMatches;
use App\Filament\Resources\Matches\Tables\MatchesTable;
use App\Models\JobMatch;
use App\Support\FeatureFlags;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JobMatchResource extends Resource
{
    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('matches') && (bool) auth()->user()?->hasPermission('matches.view');
    }

    protected static ?string $model = JobMatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Matches';

    protected static ?string $modelLabel = 'match';

    protected static ?string $pluralModelLabel = 'matches';

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'matches';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return MatchesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMatches::route('/'),
        ];
    }
}
