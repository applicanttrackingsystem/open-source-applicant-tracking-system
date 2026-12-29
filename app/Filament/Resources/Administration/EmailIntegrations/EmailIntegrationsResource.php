<?php

namespace App\Filament\Resources\Administration\EmailIntegrations;

use App\Filament\Resources\Administration\EmailIntegrations\Pages\ManageEmailIntegrations;
use App\Filament\Support\AdministrationOnly;
use App\Models\EmailIntegration;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmailIntegrationsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = EmailIntegration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/integrations';

    protected static ?string $modelLabel = 'Mailbox';

    protected static ?string $pluralModelLabel = 'Mailboxes';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('user', fn (Builder $query) => $query->where('account_id', auth()->user()->account_id));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('provider')->badge(),
                TextColumn::make('email')->weight('bold')->searchable(),
                TextColumn::make('user.display_name')->label('Belongs to'),
                TextColumn::make('status')->badge()->state(fn (EmailIntegration $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => EmailIntegration::STATUS_COLORS[$state] ?? 'gray')->description(fn (EmailIntegration $record): ?string => $record->last_error),
                TextColumn::make('last_checked_at')->label('Last checked')->since()->placeholder('Never'),
                TextColumn::make('connected_at')->label('Connected')->since()->placeholder('—'),
            ])
            ->emptyStateHeading('No mailboxes yet')
            ->emptyStateDescription('Each person connects their own under Settings > Integrations.')
            ->defaultSort('id', 'desc')
            ->recordActions([
                ActionGroup::make([

                    DeleteAction::make()->label('Disconnect')->modalDescription('Its messages are removed from Open ATS too. The real mailbox is not touched.'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEmailIntegrations::route('/'),
        ];
    }
}
