<?php

namespace App\Filament\Resources\Administration\Users;

use App\Filament\Resources\Administration\Users\Pages\ManageUsers;
use App\Filament\Support\AdminRoleOnly;
use App\Models\User;
use App\Services\AuditLogger;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersResource extends Resource
{
    use AdminRoleOnly;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/users';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Users';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('account_id', auth()->user()->account_id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('first_name')->label('First name')->required()->maxLength(100),
            TextInput::make('last_name')->label('Last name')->maxLength(100),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
            TextInput::make('password')->password()->revealable()->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn ($state): bool => filled($state))->minLength(8),
            Select::make('roles')->relationship('roles', 'name', fn (Builder $query) => $query->where('account_id', auth()->user()->account_id))->multiple()->preload()->native(false),
            Select::make('groups')->relationship('groups', 'name', fn (Builder $query) => $query->where('account_id', auth()->user()->account_id))->multiple()->preload()->native(false),
            Toggle::make('is_active')->label('Active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->icon('heroicon-m-user-circle')->weight('bold')->color('primary')->searchable(['first_name', 'last_name'])->state(fn ($record) => $record->displayName()),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('roles.name')->label('Roles')->badge(),
                TextColumn::make('groups.name')->label('Groups')->badge()->color('gray'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_login_at')->label('Last login')->since()->placeholder('Never'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create User')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(function (array $data): array {
                        $data['account_id'] = auth()->user()->account_id;
                        $data['name'] = trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? ''));

                        return $data;
                    })
                    ->after(fn (User $record) => self::logAccess($record)),
            ])
            ->recordActions([
                ActionGroup::make([

                    EditAction::make()->after(fn (User $record) => self::logAccess($record)),
                ]),
            ]);
    }

    private static function logAccess(User $user): void
    {
        $user->unsetRelation('roles');
        AuditLogger::write('User access saved', auth()->user(), ['user' => $user->email, 'roles' => $user->roles->pluck('name')->all()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
