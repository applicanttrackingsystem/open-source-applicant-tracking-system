<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\Activity;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'activities';

    protected static ?string $title = 'Activities';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Activity')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                    Select::make('type')->options(Options::activityTypes())->required()->native(false)->live(),
                    Select::make('priority')->options(Options::activityPriorities())->default('medium')->required()->native(false),
                    Select::make('context_type')
                        ->label('Related to')
                        ->options(fn (): array => $this->contextTypeOptions())
                        ->default('general')
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('context_id', null))
                        ->visible(fn (): bool => count($this->contextTypeOptions()) > 1),
                    Select::make('context_id')
                        ->label(fn (Get $get): string => $get('context_type') === 'contact' ? 'Contact' : ($this->getOwnerRecord() instanceof Job ? 'Candidate match' : 'Job match'))
                        ->options(fn (Get $get): array => $this->contextOptions((string) $get('context_type')))
                        ->searchable()
                        ->native(false)
                        ->required(fn (Get $get): bool => in_array($get('context_type'), ['match', 'contact'], true))
                        ->visible(fn (Get $get): bool => in_array($get('context_type'), ['match', 'contact'], true)),
                    Textarea::make('description')->rows(3)->columnSpanFull(),
                ]),
            Section::make('Schedule')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('starts_at')->required()->seconds(false),
                    TextInput::make('duration_minutes')->label('Duration (minutes)')->numeric()->default(30)->required(),
                    Select::make('status')->options(Options::activityStatuses())->default('open')->required()->native(false),
                    Select::make('assignees')
                        ->label('Assigned to')
                        ->relationship('assignees', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn (User $record) => $record->displayName())
                        ->multiple()
                        ->preload(),
                ]),
            Section::make('Meeting details')
                ->columns(2)
                ->visible(fn (Get $get): bool => in_array($get('type'), ['interview', 'meeting', 'call'], true))
                ->schema([
                    Select::make('meeting_provider')->label('Meeting provider')->options(['manual' => 'Manual URL', 'microsoft_teams' => 'Microsoft Teams', 'google_meet' => 'Google Meet'])->native(false),
                    TextInput::make('meeting_url')->label('Meeting link')->url()->maxLength(500),
                    TextInput::make('location')->label('Location')->maxLength(255)->columnSpanFull(),
                    Toggle::make('is_visible_to_guests')->label('Share with guest')->default(false),
                ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function contextTypeOptions(): array
    {
        $owner = $this->getOwnerRecord();

        return match (true) {
            $owner instanceof Candidate, $owner instanceof Job => ['general' => 'General', 'match' => 'Match'],
            $owner instanceof Organization => ['general' => 'General', 'contact' => 'Contact'],
            default => ['general' => 'General'],
        };
    }

    /**
     * @return array<int|string, string>
     */
    protected function contextOptions(string $contextType): array
    {
        $owner = $this->getOwnerRecord();

        if ($contextType === 'match' && $owner instanceof Candidate) {
            return $owner->matches()->with('job')->get()->mapWithKeys(fn ($match): array => [$match->id => (string) $match->job?->position_name])->all();
        }

        if ($contextType === 'match' && $owner instanceof Job) {
            return $owner->matches()->with('candidate')->get()->mapWithKeys(fn ($match): array => [$match->id => (string) $match->candidate?->full_name])->all();
        }

        if ($contextType === 'contact' && $owner instanceof Organization) {
            return $owner->contacts()->pluck('full_name', 'id')->all();
        }

        return [];
    }

    protected function contextLabel(Activity $record): string
    {
        return match ($record->context_type) {
            'match' => 'Match: '.($this->contextOptions('match')[$record->context_id] ?? '—'),
            'contact' => 'Contact: '.($this->contextOptions('contact')[$record->context_id] ?? '—'),
            default => 'General',
        };
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('context_type')->label('Related to')->state(fn (Activity $record): string => $this->contextLabel($record))->color('gray'),
                TextColumn::make('starts_at')->dateTime()->sortable(),
                TextColumn::make('priority')->badge()->color(fn (string $state) => match ($state) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'completed' ? 'success' : 'info'),
            ])
            ->defaultSort('starts_at', 'desc')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('You have not scheduled any activities yet')
            ->emptyStateDescription('All scheduled activities will be displayed on this page once the first activity has been scheduled.')
            ->emptyStateActions([
                CreateAction::make('createFromEmpty')->label('Add activity')->icon('heroicon-o-plus')->mutateFormDataUsing(function (array $data) {
                    $data['created_by'] = auth()->id();
                    $data['account_id'] = auth()->user()->account_id;

                    return $data;
                }),
            ])
            ->headerActions([
                CreateAction::make()->label('Add activity')->icon('heroicon-o-plus')->visible(fn (): bool => $this->getRelationship()->exists())->mutateFormDataUsing(function (array $data) {
                    $data['created_by'] = auth()->id();
                    $data['account_id'] = auth()->user()->account_id;

                    return $data;
                }),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }
}
