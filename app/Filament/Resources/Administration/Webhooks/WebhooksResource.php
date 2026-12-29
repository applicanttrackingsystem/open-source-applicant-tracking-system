<?php

namespace App\Filament\Resources\Administration\Webhooks;

use App\Filament\Resources\Administration\Webhooks\Pages\ManageWebhooks;
use App\Models\Webhook;
use App\Services\WebhookSender;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class WebhooksResource extends Resource
{
    protected static ?string $model = Webhook::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/webhooks';

    protected static ?string $modelLabel = 'Webhook';

    protected static ?string $pluralModelLabel = 'Webhooks';

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('open_api') && (bool) auth()->user()?->hasPermission('administration.edit');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100),
            TextInput::make('url')->label('Address')->url()->startsWith('https://')->required()->maxLength(500)
                ->helperText('Must start with https:// and be reachable on the internet.'),
            CheckboxList::make('events')->label('Send when')->options(WebhookSender::EVENTS)->columns(2)->required()->columnSpanFull(),
            Toggle::make('is_active')->label('Active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('url')->label('Address')->limit(45),
                TextColumn::make('events')->label('Events')->state(fn (Webhook $record): int => count($record->events ?? [])),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_sent_at')->label('Last sent')->since()->placeholder('Never'),
                TextColumn::make('last_error')->label('Last result')->state(fn (Webhook $record): ?string => $record->last_sent_at ? ($record->last_error ?: 'Delivered') : null)
                    ->color(fn (Webhook $record): string => $record->last_error ? 'danger' : 'success')->placeholder('—')->wrap(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No webhooks yet')
            ->emptyStateDescription('A webhook tells another system, such as Zapier or your own server, when something happens here.')
            ->headerActions([
                CreateAction::make()->label('Create Webhook')->icon('heroicon-o-plus')
                    ->mutateDataUsing(fn (array $data): array => $data + ['account_id' => auth()->user()->account_id, 'secret' => Str::random(40)]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('test')->label('Send test')->icon('heroicon-o-paper-airplane')
                        ->action(function (Webhook $record): void {
                            $ok = app(WebhookSender::class)->send($record, 'test', ['message' => 'Hello from Open ATS']);
                            $note = Notification::make()->title($ok ? 'Delivered' : 'Not delivered')->body($record->last_error);
                            ($ok ? $note->success() : $note->danger())->send();
                        }),
                    Action::make('secret')->label('Show signing secret')->icon('heroicon-o-key')
                        ->modalDescription('Check the X-OpenATS-Signature header: it is "sha256=" and the HMAC-SHA256 of the raw body with this secret.')
                        ->fillForm(fn (Webhook $record): array => ['secret' => $record->secret])
                        ->schema([TextInput::make('secret')->readOnly()->copyable()])
                        ->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWebhooks::route('/')];
    }
}
