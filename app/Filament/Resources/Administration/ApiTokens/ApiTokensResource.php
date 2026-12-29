<?php

namespace App\Filament\Resources\Administration\ApiTokens;

use App\Filament\Resources\Administration\ApiTokens\Pages\ManageApiTokens;
use App\Models\ApiToken;
use App\Services\AuditLogger;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiTokensResource extends Resource
{
    protected static ?string $model = ApiToken::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/open-api';

    protected static ?string $modelLabel = 'API key';

    protected static ?string $pluralModelLabel = 'Open API';

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('open_api') && (bool) auth()->user()?->hasPermission('administration.edit');
    }

    /** Shows the new key once. Also used by Settings > AI assistants. */
    public static function createAction(bool $mayWrite = true): Action
    {
        return Action::make('createKey')->label('Create API key')->icon('heroicon-o-plus')
            ->modalDescription('The key acts as you and can never do more than you can.')
            ->schema([
                TextInput::make('name')->label('What is it for?')->required()->maxLength(100),
                DatePicker::make('expires_at')->label('Expires')->minDate(now()->addDay())->helperText('Leave empty for a key that does not expire.'),
                ...($mayWrite ? [Toggle::make('can_write')->label('May add records')->helperText('Off means the key can only read.')] : []),
            ])
            ->action(function (array $data) use ($mayWrite): void {
                [$token, $plain] = ApiToken::issue(auth()->user(), $data['name'], $mayWrite && ($data['can_write'] ?? false), $data['expires_at'] ?? null);
                AuditLogger::write('API key created', auth()->user(), ['key' => $token->name]);

                Notification::make()->title('Copy your key now. It is not shown again.')->body($plain)->success()->persistent()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('user.display_name')->label('Acts as'),
                IconColumn::make('can_write')->label('May add')->boolean(),
                TextColumn::make('last_used_at')->label('Last used')->since()->placeholder('Never'),
                TextColumn::make('expires_at')->label('Expires')->date()->placeholder('Never'),
                TextColumn::make('created_at')->label('Created')->date(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No API keys yet')
            ->emptyStateDescription('A key lets your own software read and add records.')
            ->headerActions([
                self::createAction(),
                Action::make('docs')->label('How to use')->icon('heroicon-o-book-open')->color('gray')
                    ->modalContent(fn () => view('filament.pages.administration.api-docs', ['base' => url('/api/v1')]))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Close'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Revoke')->modalHeading('Revoke API key')->modalDescription('Anything using this key stops working at once.')
                    ->after(fn (ApiToken $record) => AuditLogger::write('API key revoked', auth()->user(), ['key' => $record->name])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageApiTokens::route('/')];
    }
}
