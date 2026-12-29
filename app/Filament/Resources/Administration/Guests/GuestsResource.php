<?php

namespace App\Filament\Resources\Administration\Guests;

use App\Enums\GuestStatus;
use App\Filament\Guest\GuestActions;
use App\Filament\Resources\Administration\Guests\Pages\ManageGuests;
use App\Filament\Support\AdministrationOnly;
use App\Models\Contact;
use App\Models\Job;
use App\Models\Organization;
use App\Support\Options;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GuestsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/guests';

    protected static ?string $modelLabel = 'Guest';

    protected static ?string $pluralModelLabel = 'Guests';

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guest_status', '!=', GuestStatus::NotConverted->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Repeater::make('guestAccess')
                ->label('Job access')
                ->relationship()
                ->addActionLabel('Share another job')
                ->columns(2)
                ->schema([
                    Select::make('job_id')
                        ->label('Job')
                        ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))
                        ->searchable()
                        ->required(fn (Get $get) => $get('access_level') === 'specific')
                        ->native(false),
                    Select::make('access_level')->options(Options::guestAccessLevels())->default(fn () => auth()->user()?->account?->setting('guest_defaults.access_level'))->required()->native(false),
                    Toggle::make('can_see_notes')->label('Can see notes')->default(fn () => (bool) auth()->user()?->account?->setting('guest_defaults.can_see_notes')),
                    Toggle::make('can_see_attachments')->label('Can see attachments')->default(fn () => (bool) auth()->user()?->account?->setting('guest_defaults.can_see_attachments')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('organization')->withCount('guestAccess'))
            ->columns([
                TextColumn::make('full_name')->label('Guest name')->icon('heroicon-m-user-circle')->weight('bold')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->copyable()->placeholder('—'),
                TextColumn::make('organization.name')->label(Terminology::organization())->icon('heroicon-m-building-office')->sortable(),
                TextColumn::make('guest_access_count')->label('Jobs shared')->badge()->sortable(),
                TextColumn::make('guest_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->color(fn ($state) => $state?->color() ?? 'gray'),
                TextColumn::make('created_at')->label('Created date')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('guest_status')
                    ->label('Status')
                    ->options(collect(GuestStatus::options())->except(GuestStatus::NotConverted->value)->all()),
                SelectFilter::make('organization_id')
                    ->label(Terminology::organization())
                    ->options(fn () => Organization::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('inviteGuest')
                    ->label('Invite guest')
                    ->icon('heroicon-o-plus')
                    ->modalHeading('Invite a contact as guest')
                    ->schema([
                        Select::make('contact_id')
                            ->label('Contact')
                            ->options(fn () => Contact::query()->where('guest_status', GuestStatus::NotConverted->value)->whereNotNull('email')->orderBy('full_name')->pluck('full_name', 'id'))
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->helperText('Only contacts with an email address can be invited.'),
                    ])
                    ->action(function (array $data): void {
                        $contact = Contact::query()->findOrFail($data['contact_id']);
                        $contact->guestAccess()->firstOrCreate([], ['access_level' => 'all', 'can_see_notes' => false, 'can_see_attachments' => false]);
                        GuestActions::deliver($contact);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('Manage access')->modalHeading('Manage job access'),
                    GuestActions::send(),
                    GuestActions::link(),
                    Action::make('disable')
                        ->label('Disable')
                        ->icon('heroicon-o-no-symbol')
                        ->requiresConfirmation()
                        ->visible(fn (Contact $record) => $record->guest_status !== GuestStatus::Disabled)
                        ->action(fn (Contact $record) => $record->update(['guest_status' => GuestStatus::Disabled])),
                    Action::make('enable')
                        ->label('Enable')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn (Contact $record) => $record->guest_status === GuestStatus::Disabled)
                        ->action(fn (Contact $record) => $record->update(['guest_status' => GuestStatus::Active])),
                    Action::make('revoke')
                        ->label('Remove guest access')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Contact $record): void {
                            $record->guestAccess()->delete();
                            $record->update(['guest_status' => GuestStatus::NotConverted]);
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGuests::route('/'),
        ];
    }
}
