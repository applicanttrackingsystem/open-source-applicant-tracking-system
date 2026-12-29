<?php

namespace App\Filament\Resources\Administration\Automations;

use App\Filament\Resources\Administration\Automations\Pages\ManageAutomations;
use App\Models\Automation;
use App\Models\EmailTemplate;
use App\Models\Job;
use App\Models\JobPipelineStage;
use App\Models\User;
use App\Support\FeatureFlags;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class AutomationsResource extends Resource
{
    protected static ?string $model = Automation::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/automations';

    protected static ?string $modelLabel = 'Automation';

    protected static ?string $pluralModelLabel = 'Automations';

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('automations') && (bool) auth()->user()?->hasPermission('administration.edit');
    }

    public static function form(Schema $schema): Schema
    {
        $onJob = fn (Get $get): bool => str_starts_with((string) $get('trigger'), 'match.');
        $does = fn (string ...$actions) => fn (Get $get): bool => in_array($get('action'), $actions, true);

        return $schema->components([
            TextInput::make('name')->required()->maxLength(150)->columnSpanFull(),
            Section::make('When')->columns(2)->columnSpanFull()->schema([
                Select::make('trigger')->label('This happens')->options(Automation::TRIGGERS)->required()->native(false)->live()->columnSpanFull(),
                Select::make('conditions.job_id')->label('Only for job')->placeholder('Any job')->visible($onJob)->searchable()
                    ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id')),
                Select::make('conditions.stage')->label('Only when the new stage is')->placeholder('Any stage')->visible(fn (Get $get): bool => $get('trigger') === 'match.stage_changed')
                    ->options(fn () => JobPipelineStage::query()->whereHas('pipeline')->orderBy('position')->pluck('name', 'name')),
            ]),
            Section::make('Do this')->columns(2)->columnSpanFull()->schema([
                Select::make('action')->options(Automation::ACTIONS)->required()->native(false)->live()->columnSpanFull(),
                Select::make('settings.user_id')->label('Who')->placeholder('Owner of the job or candidate')->visible($does('notify', 'task'))
                    ->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->where('is_active', true)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()])),
                TextInput::make('settings.days')->label('Due in days')->numeric()->minValue(0)->maxValue(365)->default(1)->visible($does('task')),
                TextInput::make('settings.tag')->label('Tag')->required()->maxLength(100)->visible($does('tag')),
                Select::make('settings.template_id')->label('Email template')->required()->visible($does('email'))
                    ->helperText('Sent as plain text. Skipped when the candidate has no email address or refused email.')
                    ->options(fn () => EmailTemplate::query()->where('account_id', auth()->user()->account_id)->orderBy('name')->pluck('name', 'id')),
                Textarea::make('settings.message')->label('Text')->rows(3)->maxLength(1000)->columnSpanFull()->visible($does('notify', 'task', 'note'))->required($does('note'))
                    ->helperText('You can use {{candidate.full_name}}, {{job.position_name}} and {{match.stage}}.'),
            ]),
            Toggle::make('is_active')->label('Active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('trigger')->label('When')->formatStateUsing(fn (string $state): string => Automation::TRIGGERS[$state] ?? $state),
                TextColumn::make('action')->label('Does')->badge()->formatStateUsing(fn (string $state): string => Automation::ACTIONS[$state] ?? $state),
                ToggleColumn::make('is_active')->label('Active'),
                TextColumn::make('run_count')->label('Runs'),
                TextColumn::make('last_run_at')->label('Last run')->since()->placeholder('Never'),
                TextColumn::make('last_error')->label('Problem')->color('danger')->placeholder('—')->wrap(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No automations yet')
            ->emptyStateDescription('Example: when a candidate reaches Offered, tell the job owner. File imports never set off automations.')
            ->headerActions([
                CreateAction::make()->label('Create Automation')->icon('heroicon-o-plus')
                    ->mutateDataUsing(fn (array $data): array => $data + ['account_id' => auth()->user()->account_id, 'created_by' => auth()->id()]),
            ])
            ->recordActions([ActionGroup::make([EditAction::make(), DeleteAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAutomations::route('/')];
    }
}
