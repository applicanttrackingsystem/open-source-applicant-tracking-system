<?php

namespace App\Filament\Resources\JobRequisitions;

use App\Filament\Resources\JobRequisitions\Pages\ManageJobRequisitions;
use App\Filament\Resources\Jobs\JobResource;
use App\Models\Job;
use App\Models\JobPipeline;
use App\Models\JobRequisition;
use App\Models\Organization;
use App\Models\User;
use App\Services\Notifier;
use App\Support\DisplayPreferences;
use App\Support\FeatureFlags;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class JobRequisitionResource extends Resource
{
    protected static ?string $model = JobRequisition::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Recruiting';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'job-requisitions';

    protected static ?string $modelLabel = 'Job requisition';

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('job_requisitions') && (bool) auth()->user()?->hasPermission('job_requisitions.view');
    }

    public static function mayDecide(): bool
    {
        return (bool) auth()->user()?->hasPermission('job_requisitions.approve');
    }

    /** People follow their own requests; those who decide see all of them. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['organization', 'requester', 'job'])
            ->when(! self::mayDecide(), fn (Builder $query) => $query->where('requested_by', auth()->id()));
    }

    public static function canCreate(): bool
    {
        return self::canAccess() && (bool) auth()->user()?->hasPermission('job_requisitions.create');
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status === 'pending' && ($record->requested_by === auth()->id() || self::mayDecide());
    }

    public static function canDelete(Model $record): bool
    {
        return self::canEdit($record);
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = self::mayDecide() ? JobRequisition::query()->where('status', 'pending')->count() : 0;

        return $waiting ? (string) $waiting : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('position_name')->label('Position name')->required()->maxLength(255),
            Select::make('organization_id')->label(fn (): string => Terminology::organization())->options(fn () => Organization::query()->orderBy('name')->pluck('name', 'id'))->searchable()->required(),
            TextInput::make('headcount')->numeric()->integer()->minValue(1)->maxValue(1000)->default(1)->required(),
            Select::make('contract_type')->label('Contract')->options(Options::contractTypes())->native(false),
            TextInput::make('location')->maxLength(255),
            DatePicker::make('needed_by')->label('Needed by'),
            TextInput::make('min_salary')->label('Minimum salary')->numeric()->minValue(0),
            TextInput::make('max_salary')->label('Maximum salary')->numeric()->minValue(0)->gte('min_salary'),
            Select::make('currency')->options(Options::currencies())->default(fn (): string => DisplayPreferences::get('currency') ?: 'USD')->required()->native(false),
            Textarea::make('reason')->label('Why is this job needed?')->required()->rows(3)->maxLength(2000)->columnSpanFull(),
            RichEditor::make('description')->label('Job description')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position_name')->label('Position')->weight('bold')->searchable()->sortable(),
                TextColumn::make('organization.name')->label(fn (): string => Terminology::organization())->placeholder('—'),
                TextColumn::make('headcount')->label('People'),
                TextColumn::make('requester.display_name')->label('Asked by'),
                TextColumn::make('needed_by')->label('Needed by')->date()->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => JobRequisition::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => ['approved' => 'success', 'rejected' => 'danger'][$state] ?? 'warning')
                    ->description(fn (JobRequisition $record): ?string => $record->decision_note),
                TextColumn::make('reason')->label('Why')->limit(60)->toggleable(),
                TextColumn::make('created_at')->label('Asked on')->date()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(JobRequisition::STATUSES)])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No requisitions yet')
            ->emptyStateDescription('Ask for a new job here. Once approved, it opens as a job in planning.')
            ->headerActions([
                CreateAction::make()->label('Request a job')->icon('heroicon-o-plus')->modalHeading('Request a job')
                    ->mutateDataUsing(fn (array $data): array => $data + ['requested_by' => auth()->id()])
                    ->after(fn (JobRequisition $record) => self::tellDeciders($record)),
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check')->color('success')->button()
                    ->visible(fn (JobRequisition $record): bool => $record->status === 'pending' && self::mayDecide())
                    ->modalDescription('A job in planning is created, owned by the person who asked.')
                    ->schema([Textarea::make('note')->label('Note')->maxLength(1000)])
                    ->action(fn (JobRequisition $record, array $data) => self::decide($record, true, $data['note'] ?? null)),
                Action::make('reject')->icon('heroicon-o-x-mark')->color('danger')->button()->outlined()
                    ->visible(fn (JobRequisition $record): bool => $record->status === 'pending' && self::mayDecide())
                    ->schema([Textarea::make('note')->label('Why not?')->required()->maxLength(1000)])
                    ->action(fn (JobRequisition $record, array $data) => self::decide($record, false, $data['note'])),
                Action::make('openJob')->label('Open job')->icon('heroicon-o-briefcase')->link()
                    ->visible(fn (JobRequisition $record): bool => (bool) $record->job)
                    ->url(fn (JobRequisition $record): string => JobResource::getUrl('view', ['record' => $record->job])),
                ActionGroup::make([EditAction::make(), DeleteAction::make()]),
            ]);
    }

    public static function decide(JobRequisition $record, bool $approve, ?string $note): void
    {
        abort_unless(self::mayDecide(), 403);

        $done = DB::transaction(function () use ($record, $approve, $note): bool {
            // Two people may press at the same moment; only the first counts.
            $record = JobRequisition::query()->lockForUpdate()->findOrFail($record->id);

            if ($record->status !== 'pending') {
                return false;
            }

            $job = null;

            if ($approve) {
                $pipeline = JobPipeline::query()->orderByDesc('is_default')->value('id');
                abort_unless((bool) $pipeline, 422, 'Create a job pipeline first.');
                $job = Job::query()->create($record->only(['position_name', 'organization_id', 'location', 'headcount', 'contract_type', 'min_salary', 'max_salary', 'currency', 'description']) + [
                    'pipeline_id' => $pipeline,
                    'expected_close_date' => $record->needed_by,
                    'status' => 'planning',
                    'owner_id' => $record->requested_by,
                    'created_by' => auth()->id(),
                ]);
            }

            $record->update(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => auth()->id(), 'decided_at' => now(), 'decision_note' => $note, 'job_id' => $job?->id]);

            return true;
        });

        if (! $done) {
            Notification::make()->title('Someone already decided this')->warning()->send();

            return;
        }

        $record->refresh();
        Notifier::send($record->requester, 'assignments', $record->position_name.($approve ? ' was approved' : ' was rejected'), (string) ($note ?: ($approve ? 'The job is open in planning.' : '')), self::getUrl());
        Notification::make()->title($approve ? 'Approved. The job was created.' : 'Rejected')->success()->send();
    }

    private static function tellDeciders(JobRequisition $record): void
    {
        User::query()->where('account_id', $record->account_id)->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->hasPermission('administration.edit'))
            ->each(fn (User $user) => Notifier::send($user, 'assignments', 'New job requisition', $record->position_name.' is waiting for approval.', self::getUrl()));
    }

    public static function getPages(): array
    {
        return ['index' => ManageJobRequisitions::route('/')];
    }
}
