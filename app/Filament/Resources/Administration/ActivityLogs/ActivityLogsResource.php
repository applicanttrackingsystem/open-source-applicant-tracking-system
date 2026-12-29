<?php

namespace App\Filament\Resources\Administration\ActivityLogs;

use App\Filament\Resources\Administration\ActivityLogs\Pages\ManageActivityLogs;
use App\Filament\Support\AdministrationOnly;
use App\Models\HistoryLog;
use App\Models\User;
use App\Support\Terminology;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = HistoryLog::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/logs';

    protected static ?string $modelLabel = 'Log';

    protected static ?string $pluralModelLabel = 'Logs';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('account_id', auth()->user()->account_id)->with('actor');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('actor.display_name')->label('User')->icon('heroicon-m-user-circle')->color('primary')->placeholder('System'),
                TextColumn::make('message')->label('Action')->state(fn (HistoryLog $record): string => $record->description())->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('details->message', 'like', "%{$search}%")),
                TextColumn::make('entity_type')->label('Record')->badge()->color('gray')->formatStateUsing(fn (string $state): string => ucfirst($state === 'organization' ? Terminology::organization() : $state)),
                TextColumn::make('created_at')->label('Date and time')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('actor_id')->label('User')->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()])),
                SelectFilter::make('entity_type')->label('Record')->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => Terminology::organization(), 'contact' => 'Contact', 'match' => 'Match', 'folder' => 'Folder']),
                Filter::make('period')->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }
}
