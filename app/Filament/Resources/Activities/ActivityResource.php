<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ActivityCalendar;
use App\Filament\Resources\Activities\Pages\ManageActivities;
use App\Filament\Support\ListLayout;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Contact;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Options;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Filters\QueryBuilder\Constraints\DateConstraint;
use Filament\Tables\Filters\QueryBuilder\Constraints\TextConstraint;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'activities';

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return array<string, class-string>
     */
    protected static function entityModels(): array
    {
        return [
            'candidate' => Candidate::class,
            'job' => Job::class,
            'organization' => Organization::class,
            'contact' => Contact::class,
        ];
    }

    /**
     * @return array<int|string, string>
     */
    protected static function entityOptions(?string $type): array
    {
        return match ($type) {
            'candidate' => Candidate::query()->orderBy('full_name')->limit(500)->pluck('full_name', 'id')->all(),
            'job' => Job::query()->orderBy('position_name')->limit(500)->pluck('position_name', 'id')->all(),
            'organization' => Organization::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all(),
            'contact' => Contact::query()->orderBy('full_name')->limit(500)->pluck('full_name', 'id')->all(),
            default => [],
        };
    }

    public static function form(Schema $schema): Schema
    {
        $people = fn () => User::query()->where('account_id', auth()->user()->account_id);

        return $schema->components([
            TextInput::make('title')->label('Activity title')->required()->maxLength(255)->columnSpanFull(),
            ToggleButtons::make('type')->hiddenLabel()->options(Options::activityTypes())->default('call')->required()->inline()->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Starts at')->required()->seconds(false)->default(fn () => now()->addHour()->startOfHour()),
            TextInput::make('duration_minutes')->label('Duration (minutes)')->numeric()->minValue(0)->maxValue(100000)->default(30)->required(),
            Select::make('entity_type')
                ->label('Related to')
                ->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => Terminology::organization(), 'contact' => 'Contact'])
                ->live()
                ->afterStateUpdated(fn ($set) => $set('entity_id', null)),
            Select::make('entity_id')
                ->label('Record')
                ->options(fn ($get): array => static::entityOptions($get('entity_type')))
                ->searchable()
                ->required(fn ($get): bool => filled($get('entity_type'))),
            Select::make('attendeeCandidates')->label('Candidate attendees')->relationship('attendeeCandidates', 'full_name')->multiple()->searchable()->preload(),
            Select::make('attendeeContacts')->label('Contact attendees')->relationship('attendeeContacts', 'full_name')->multiple()->searchable()->preload(),
            TextInput::make('meeting_url')->label('Meeting URL')->url()->startsWith(['http://', 'https://'])->maxLength(500),
            TextInput::make('location')->maxLength(255),
            Select::make('assignees')
                ->label('Assigned to')
                ->relationship('assignees', 'first_name', fn (Builder $query) => $query->where('users.account_id', auth()->user()->account_id))
                ->getOptionLabelFromRecordUsing(fn (User $record) => $record->displayName())
                ->default(fn () => [auth()->id()])
                ->multiple()
                ->preload(),
            Select::make('priority')->options(Options::activityPriorities())->default('medium')->required()->native(false),
            Select::make('status')->options(Options::activityStatuses())->default('open')->required()->native(false),
            Textarea::make('description')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()
            ->model(Activity::class)
            ->label('Create Activity')
            ->icon('heroicon-o-plus')
            ->modalWidth('2xl')
            ->schema(fn (Schema $schema): Schema => static::form($schema))
            ->visible(fn (): bool => static::canCreate())
            ->mutateDataUsing(function (array $data): array {
                $data['account_id'] = auth()->user()->account_id;
                $data['created_by'] = auth()->id();

                return $data;
            })
            ->after(fn (Activity $record) => static::tellAssignees($record));
    }

    /** @param array<int, int> $already user ids who were assigned before */
    public static function tellAssignees(Activity $activity, array $already = []): void
    {
        $activity->assignees()->whereKeyNot($already)->get()
            ->each(fn (User $user) => Notifier::send($user, 'assignments', 'An activity was assigned to you', $activity->title.' on '.$activity->starts_at->format('d M Y H:i')));
    }

    /** Edit action that tells only the people added by this change. */
    public static function editAction(EditAction $action): EditAction
    {
        $before = [];

        return $action
            ->beforeFormValidated(function (Activity $record) use (&$before): void {
                $before = $record->assignees()->pluck('users.id')->all();
            })
            ->after(function (Activity $record) use (&$before): void {
                static::tellAssignees($record, $before);
            });
    }

    public static function table(Table $table): Table
    {
        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->with(['entity', 'assignees', 'author', 'attendeeCandidates', 'attendeeContacts']))
            ->columns([
                TextColumn::make('title')->label('Title')->weight('bold')->color('primary')->searchable()->sortable(),
                TextColumn::make('type')->badge()->sortable()->formatStateUsing(fn ($state) => Options::activityTypes()[$state] ?? $state),
                TextColumn::make('related')
                    ->label('Related to')
                    ->state(fn (Activity $record): ?string => $record->entity?->full_name ?? $record->entity?->position_name ?? $record->entity?->name)
                    ->placeholder('—'),
                TextColumn::make('starts_at')->label('Date')->date()->sortable(),
                TextColumn::make('time')->state(fn (Activity $record): string => $record->starts_at->format('H:i')),
                TextColumn::make('duration_minutes')->label('Duration')->suffix(' mins'),
                TextColumn::make('assignees')->state(fn (Activity $record): array => $record->assignees->map->displayName()->all())->listWithLineBreaks()->placeholder('—'),
                TextColumn::make('attendees')->state(fn (Activity $record): array => $record->attendeeCandidates->concat($record->attendeeContacts)->pluck('full_name')->all())->listWithLineBreaks()->placeholder('—'),
                TextColumn::make('creator')->state(fn (Activity $record): ?string => $record->author?->displayName())->toggleable(),
                TextColumn::make('created_at')->label('Created date')->date()->sortable()->toggleable(),
                TextColumn::make('priority')->badge()->toggleable(isToggledHiddenByDefault: true)->color(fn ($state) => match ($state) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('status')->badge()->color(fn ($state) => $state === 'completed' ? 'success' : 'info')->formatStateUsing(fn ($state) => Options::activityStatuses()[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('assignee')
                    ->label('Assignee')
                    ->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                    ->default(fn () => auth()->id())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q->where(fn (Builder $mine) => $mine
                        ->whereHas('assignees', fn (Builder $a) => $a->where('users.id', $id))
                        // Nobody assigned: it stays with the person who made it.
                        ->orWhere(fn (Builder $none) => $none->whereDoesntHave('assignees')->where('created_by', $id))))),
                SelectFilter::make('type')->options(Options::activityTypes()),
                SelectFilter::make('priority')->options(Options::activityPriorities()),
                QueryBuilder::make('conditions')->label('Conditions')->constraints([
                    TextConstraint::make('title'),
                    DateConstraint::make('starts_at')->label('Date'),
                    DateConstraint::make('created_at')->label('Created date'),
                ]),
            ])
            ->defaultSort('starts_at')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('No activities found')
            ->emptyStateDescription('No activities match this view and the filters. Change them to try again.')
            ->headerActions([static::createAction()])
            ->recordActions([
                ActionGroup::make([
                    Action::make('complete')
                        ->label('Mark as completed')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn (Activity $record): bool => $record->status !== 'completed' && static::canEdit($record))
                        ->action(fn (Activity $record) => $record->update(['status' => 'completed'])),
                    static::editAction(EditAction::make()->modalWidth('2xl')),
                    DeleteAction::make(),
                ]),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('completeSelected')
                        ->label('Mark as completed')
                        ->icon('heroicon-o-check-circle')
                        ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('activities.edit'))
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'completed']))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]), 'activities');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivities::route('/'),
            'calendar' => ActivityCalendar::route('/calendar'),
        ];
    }
}
