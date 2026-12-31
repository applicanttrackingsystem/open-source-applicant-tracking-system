<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\JobMatch;
use App\Support\FeatureFlags;
use App\Support\Terminology;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Employees: a person-first roster of the people an agency currently has placed
 * and working. Distinct from Placements (the placement records). Agency only —
 * in company mode the Placements resource is already the people view.
 */
class EmployeeResource extends Resource
{
    protected static ?string $model = JobMatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'team';

    protected static ?string $navigationLabel = 'Employees';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employees';

    public static function canAccess(): bool
    {
        return Terminology::isAgency()
            && FeatureFlags::enabled('employment')
            && (bool) auth()->user()?->hasPermission('candidates.view');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
        ];
    }
}
