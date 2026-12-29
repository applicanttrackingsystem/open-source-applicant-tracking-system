<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Resources\Administration\Guests\GuestsResource;
use App\Filament\Resources\Administration\Roles\RolesResource;
use App\Filament\Resources\Administration\UserGroups\UserGroupsResource;
use App\Filament\Resources\Administration\Users\UsersResource;
use App\Filament\Support\AdministrationOnly;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Permission;
use App\Models\UserGroup;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class ManageAccount extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Account overview';

    protected static ?string $slug = 'administration/manage-account';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Manage account details and review the people and access settings available to your workspace.'),
                Grid::make(3)
                    ->schema([
                        Section::make('Account')
                            ->description('Company name, logo, account type, language, and security.')
                            ->schema([
                                Actions::make([
                                    Action::make('accountDetails')
                                        ->label('Open account details')
                                        ->url(AccountSettings::getUrl())
                                        ->button(),
                                ])->fullWidth(),
                            ]),
                        Section::make('Users')
                            ->description('People who can access this account.')
                            ->schema([
                                Text::make(fn (): string => 'Users: '.$this->userCount)
                                    ->weight('bold'),
                                Actions::make([Action::make('manageUsers')->label('Manage users')->url(UsersResource::getUrl())->link()]),

                            ]),
                        Section::make('Roles & permissions')
                            ->description('Roles and system permissions configured for your account.')
                            ->schema([
                                Text::make(fn (): string => "Roles: {$this->roleCount} / Permissions: {$this->permissionCount}")
                                    ->weight('bold'),
                                Actions::make([Action::make('manageRoles')->label('Manage roles')->url(RolesResource::getUrl())->link()]),

                            ]),
                        Section::make('Guests')
                            ->description('External contacts with guest access.')
                            ->schema([
                                Text::make(fn (): string => 'Guests: '.$this->guestCount)
                                    ->weight('bold'),
                                Actions::make([Action::make('manageGuests')->label('Manage guests')->url(GuestsResource::getUrl())->link()]),

                            ]),
                        Section::make('Groups')
                            ->description('Organize account users into groups.')
                            ->schema([
                                Text::make(fn (): string => 'Groups: '.$this->groupCount)
                                    ->weight('bold'),
                                Actions::make([Action::make('manageGroups')->label('Manage groups')->url(UserGroupsResource::getUrl())->link()]),

                            ]),
                    ]),
                Actions::make([
                    Action::make('backToAdministration')
                        ->label('Back to administration')
                        ->url(Administration::getUrl())
                        ->color('gray'),
                ]),
            ]);
    }

    public function getUserCountProperty(): int
    {
        return $this->account()->users()->count();
    }

    public function getRoleCountProperty(): int
    {
        return $this->account()->roles()->count();
    }

    public function getPermissionCountProperty(): int
    {
        return Permission::query()->count();
    }

    public function getGuestCountProperty(): int
    {
        return Contact::query()
            ->where('account_id', $this->account()->getKey())
            ->where('guest_status', '!=', 'not_converted')
            ->count();
    }

    public function getGroupCountProperty(): int
    {
        return UserGroup::query()
            ->where('account_id', $this->account()->getKey())
            ->count();
    }

    private function account(): Account
    {
        $account = auth()->user()?->account;

        abort_unless($account instanceof Account, 404, 'No account is associated with this user.');

        return $account;
    }
}
