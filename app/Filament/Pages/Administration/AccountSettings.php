<?php

namespace App\Filament\Pages\Administration;

use App\Enums\AccountType;
use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use App\Models\Account;
use App\Models\Attachment;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AccountSettings extends Page implements HasForms
{
    use AdministrationOnly;
    use InteractsWithForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Account details';

    protected static ?string $slug = 'administration/account';

    protected string $view = 'filament.pages.administration.account-settings';

    public ?array $data = [];

    public bool $twoFactorEnabled = false;

    public function mount(): void
    {
        $this->form->fill($this->account()->only([
            'name',
            'logo_path',
            'account_type',
            'locale',
        ]));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account details')
                    ->description('Manage the name and appearance shown for your company or agency.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Company logo')
                            ->image()->acceptedFileTypes(Attachment::PICTURES)
                            ->disk('public')
                            ->directory('accounts/logos')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->label('Display name')
                            ->required()
                            ->maxLength(255),
                        Select::make('account_type')
                            ->label('Account type')
                            ->options(AccountType::options())
                            ->required()
                            ->native(false),
                        Select::make('locale')
                            ->label('Account language')
                            ->options([
                                'en' => 'English',
                                'fr' => 'French',
                                'de' => 'German',
                                'es' => 'Spanish',
                                'hi' => 'Hindi',
                            ])
                            ->required()
                            ->native(false),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $account = $this->account();
        $account->update($this->form->getState());
        $typeChanged = $account->wasChanged('account_type');

        Notification::make()
            ->title('Account details saved')
            ->success()
            ->send();

        // The menu and headings are already drawn with the old words.
        if ($typeChanged) {
            $this->redirect(static::getUrl());
        }
    }

    public function getBreadcrumbs(): array
    {
        return [
            Administration::getUrl() => 'Administration',
            ManageAccount::getUrl() => 'Account overview',
            'Account details',
        ];
    }

    private function account(): Account
    {
        $account = auth()->user()?->account;

        abort_unless($account instanceof Account, 404, 'No account is associated with this user.');

        return $account;
    }
}
