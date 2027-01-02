<?php

namespace App\Filament\Resources\Vendors;

use App\Filament\Resources\Vendors\Pages\ManageVendors;
use App\Models\Vendor;
use App\Models\VendorSubmission;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 22;

    protected static ?string $slug = 'vendors';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return FeatureFlags::enabled('vendors') && $user?->hasPermission('vendors.view');
    }

    private static function mayEdit(): bool
    {
        return (bool) auth()->user()?->hasPermission('vendors.edit');
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->hasPermission('vendors.create');
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->hasPermission('vendors.edit');
    }

    public static function canDelete(Model $record): bool
    {
        return (bool) auth()->user()?->hasPermission('vendors.delete');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Agency name')->required()->maxLength(255),
            TextInput::make('contact_name')->label('Contact person')->maxLength(255),
            TextInput::make('email')->email()->maxLength(254),
            TextInput::make('phone')->tel()->maxLength(50),
            TextInput::make('fee_percent')->label('Fee, % of yearly salary')->numeric()->minValue(0)->maxValue(100),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false)->helperText('Off closes their page.'),
            Select::make('jobs')->label('Jobs they may work on')->multiple()->preload()->searchable()->columnSpanFull()
                ->relationship('jobs', 'position_name', fn ($query) => $query->where('is_archived', false))
                ->helperText('They see only jobs that are Active.'),
            Textarea::make('notes')->rows(3)->maxLength(5000)->columnSpanFull()->helperText('Only your team sees this.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['jobs', 'submissions']))
            ->columns([
                TextColumn::make('name')->label('Agency')->weight('bold')->searchable()->sortable()->description(fn (Vendor $record): ?string => $record->contact_name),
                TextColumn::make('email')->placeholder('—')->searchable(),
                TextColumn::make('jobs_count')->label('Jobs')->badge(),
                TextColumn::make('submissions_count')->label('Candidates sent')->badge()->color('gray'),
                TextColumn::make('hired')->label('Hired')->badge()->color('success')
                    ->state(fn (Vendor $record): int => $record->submissions()->where('was_known', false)->get()->filter(fn (VendorSubmission $sent): bool => $sent->match()?->hired_at !== null)->count()),
                TextColumn::make('fee_percent')->label('Fee')->suffix('%')->placeholder('—'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->headerActions([CreateAction::make()->label('Add vendor')->icon('heroicon-o-plus')->mutateDataUsing(fn (array $data): array => $data + ['created_by' => auth()->id()])])
            ->recordActions([
                Action::make('candidates')->icon('heroicon-o-users')->link()->modalHeading(fn (Vendor $record): string => 'Candidates from '.$record->name)
                    ->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->schema([
                        RepeatableEntry::make('sent')->hiddenLabel()->columns(4)->placeholder('Nobody yet')
                            ->state(fn (Vendor $record): array => $record->submissions()->whereHas('job')->with('job')->latest('id')->limit(100)->get()->map(fn (VendorSubmission $sent): array => [
                                'name' => $sent->submitted_name, 'job' => $sent->job->position_name, 'on' => $sent->created_at,
                                'stage' => $sent->was_known ? 'You already knew them' : ($sent->match()?->stage?->name ?? 'Removed'),
                            ])->all())
                            ->schema([TextEntry::make('name')->weight('bold'), TextEntry::make('job'), TextEntry::make('stage')->badge(), TextEntry::make('on')->label('Sent')->date()]),
                    ]),
                Action::make('link')->label('Private link')->icon('heroicon-o-link')->link()->visible(fn (): bool => self::mayEdit())
                    ->modalDescription('Send this address to the agency. Whoever has it can see the jobs you gave them and send candidates.')
                    ->fillForm(fn (Vendor $record): array => ['link' => $record->link()])
                    ->schema([TextInput::make('link')->label('Address')->readOnly()->copyable()])
                    ->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                ActionGroup::make([
                    Action::make('newLink')->label('Make a new link')->icon('heroicon-o-arrow-path')->requiresConfirmation()->visible(fn (): bool => self::mayEdit())
                        ->modalDescription('The old link stops working at once.')
                        ->action(function (Vendor $record): void {
                            $record->update(['portal_key' => Str::random(40)]);
                            Notification::make()->title('New link made')->success()->send();
                        }),
                    EditAction::make(),
                    DeleteAction::make()->modalDescription('Their candidates stay. The record of who sent them is deleted.'),
                ]),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('No vendors yet')
            ->emptyStateDescription('Add an outside agency, choose its jobs, and send it a private page where it can propose candidates.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageVendors::route('/')];
    }
}
