<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class JobsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'jobs';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'Jobs';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('position_name')
            ->columns([
                TextColumn::make('reference')->label('Reference')->copyable(),
                TextColumn::make('position_name')->label('Position')->searchable()->weight('bold'),
                TextColumn::make('location')->label('Job location')->placeholder('—'),
                TextColumn::make('headcount')->label('Headcount'),
                TextColumn::make('min_salary')->label('Minimum salary')->money(fn ($record) => $record->currency ?: 'USD')->placeholder('—'),
                TextColumn::make('max_salary')->label('Maximum salary')->money(fn ($record) => $record->currency ?: 'USD')->placeholder('—'),
                TextColumn::make('pipeline.name')->label('Job stage')->placeholder('—'),
                TextColumn::make('status')->badge()->color(fn ($state) => $state?->color() ?? 'gray')->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('matches_count')->counts('matches')->label('Candidates')->badge(),
                TextColumn::make('open_date')->date()->placeholder('—'),
                TextColumn::make('owner.display_name')->label('Owner'),
                TextColumn::make('team.name')->label('Job team')->listWithLineBreaks()->toggleable(),
                TextColumn::make('created_at')->label('Created')->dateTime()->sortable(),
            ])
            ->headerActions([
                Action::make('addJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.create'))
                    ->label('Add Job')
                    ->icon('heroicon-o-plus')
                    ->url(fn () => JobResource::getUrl('create')),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn ($record) => JobResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
