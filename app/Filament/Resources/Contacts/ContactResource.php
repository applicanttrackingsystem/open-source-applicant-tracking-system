<?php

namespace App\Filament\Resources\Contacts;

use App\Enums\GuestStatus;
use App\Filament\Resources\Candidates\Actions\ReachCandidate;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Filament\Resources\Contacts\Pages\ViewContact;
use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\RelationManagers\EmailsRelationManager;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Filament\Support\ListLayout;
use App\Models\Contact;
use App\Models\Organization;
use App\Models\User;
use App\Support\FeatureFlags;
use App\Support\Options;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContactResource extends Resource
{
    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('contacts_and_guests') && (bool) auth()->user()?->hasPermission('contacts.view');
    }

    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Contacts and Guests';

    protected static ?string $pluralModelLabel = 'Contacts and Guests';

    protected static ?string $slug = 'contacts';

    protected static ?string $recordTitleAttribute = 'full_name';

    /** Edit form. New records use the same fields through ContactActions. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...ContactForm::components(),
            Select::make('gender')->options(Options::genderOptions())->native(false),
            Select::make('email_consent')->label('Email consent')->options(Options::consents())->native(false),
            Select::make('owner_id')
                ->label('Owner')
                ->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                ->required()
                ->native(false),
        ])->columns(1);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')->inlineLabel()->columnSpanFull()->schema([
                TextEntry::make('gender')->formatStateUsing(fn ($state) => Options::genderOptions()[$state] ?? $state)->placeholder('—'),
                TextEntry::make('display_name')->label('Display name'),
                TextEntry::make('full_name')->label('Full name'),
                TextEntry::make('organization.name')->label(Terminology::organization()),
                TextEntry::make('email')->copyable()->placeholder('—'),
                TextEntry::make('phone')->label('Phone number')->copyable()->placeholder('—'),
                TextEntry::make('linkedin_url')->label('LinkedIn URL')->url(fn (?string $state) => preg_match('#^https?://#i', (string) $state) ? $state : null, true)->placeholder('—'),
                TextEntry::make('location')->placeholder('—'),
                TextEntry::make('email_consent')->label('Email consent')->formatStateUsing(fn ($state) => Options::consents()[$state] ?? $state)->badge()->color('gray'),
                TextEntry::make('guest_status')->label('Guest status')->badge()
                    ->formatStateUsing(fn (GuestStatus $state) => $state->label())
                    ->color(fn (GuestStatus $state) => $state->color()),
                TextEntry::make('linkedCandidate.full_name')->label('Linked candidate')->placeholder('—')->color('primary')
                    ->url(fn (Contact $record) => $record->linkedCandidate ? CandidateResource::getUrl('view', ['record' => $record->linkedCandidate]) : null),
                TextEntry::make('owner.display_name')->label('Owner')->placeholder('—'),
            ]),
            Section::make('Description')->columnSpanFull()->schema([
                TextEntry::make('description')->hiddenLabel()->html()->placeholder('No description'),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            EmailsRelationManager::class,
            ActivitiesRelationManager::class,
            NotesRelationManager::class,
            AttachmentsRelationManager::class,
        ];
    }

    public static function table(Table $table): Table
    {
        $table = ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->with(['organization', 'owner']))
            ->recordUrl(fn (Contact $record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('display_name')->label('Display name')->weight('bold')->color('primary')->searchable()->sortable(),
                TextColumn::make('full_name')->label('Full name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable()->copyable()->placeholder('—'),
                TextColumn::make('organization.name')->label(Terminology::organization())->sortable(),
                TextColumn::make('guest_status')
                    ->label('Guest status')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->color(fn ($state) => $state?->color() ?? 'gray'),
                TextColumn::make('created_at')->label('Created date')->date()->sortable(),
                TextColumn::make('phone')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('owner.display_name')->label('Owner')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('organization_id')
                    ->label(Terminology::organization())
                    ->options(fn () => Organization::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('guest_status')->label('Guest status')->options(GuestStatus::options()),
                QueryBuilder::make('conditions')->label('Conditions')->constraints([
                    TextConstraint::make('full_name')->label('Full name'),
                    TextConstraint::make('email'),
                    TextConstraint::make('location'),
                    DateConstraint::make('created_at')->label('Created date'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-identification')
            ->emptyStateHeading('You have not created any contacts or guests yet')
            ->emptyStateDescription('Contacts are people at your '.strtolower(Terminology::organization()).'s. Guests are contacts invited to follow the recruitment of their jobs.')
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make([
                    ContactActions::convertToGuest(),
                    ReachCandidate::findEmail('contacts.edit'),
                    ContactActions::move(),
                    EditAction::make()->modalWidth('2xl'),
                    DeleteAction::make(),
                ]),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]), 'contacts');

        // Added afterwards: the shared layout would fold a header group into its "More" menu.
        return $table->toolbarActions([
            ActionGroup::make([ContactActions::newContact(), ContactActions::newGuest()])
                ->label('Create Contact and Guest')
                ->icon('heroicon-o-plus')
                ->button()
                ->visible(fn () => static::canCreate()),
            ...$table->getToolbarActions(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContacts::route('/'),
            'view' => ViewContact::route('/{record}'),
        ];
    }
}
