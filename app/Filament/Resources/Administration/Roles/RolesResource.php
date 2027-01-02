<?php

namespace App\Filament\Resources\Administration\Roles;

use App\Filament\Resources\Administration\Roles\Pages\ManageRoles;
use App\Filament\Support\AdminRoleOnly;
use App\Models\Role;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RolesResource extends Resource
{
    use AdminRoleOnly;

    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/roles';

    protected static ?string $modelLabel = 'Role';

    protected static ?string $pluralModelLabel = 'Roles';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('account_id', auth()->user()->account_id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100),
            Select::make('preset')
                ->label('Start from an existing role')
                ->helperText('Copies that role\'s permissions below. You can then adjust them.')
                ->options(fn (): array => Role::query()
                    ->where('account_id', auth()->user()->account_id)
                    ->where('is_system', false)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->native(false)
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function ($state, Set $set): void {
                    $set('permissions', $state
                        ? Role::query()->whereKey($state)->first()?->permissions->pluck('id')->all() ?? []
                        : []);
                })
                ->visibleOn('create'),
            Select::make('permissions')->relationship('permissions', 'code')->multiple()->preload()->native(false)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                IconColumn::make('is_system')->label('System role')->boolean(),
                TextColumn::make('permissions_count')->label('Permissions')->counts('permissions'),
                TextColumn::make('users_count')->label('Users')->counts('users'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Role')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(function (array $data): array {
                        $data['account_id'] = auth()->user()->account_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([

                    EditAction::make(),
                    DeleteAction::make()->visible(fn ($record): bool => ! $record->is_system),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRoles::route('/'),
        ];
    }
}
