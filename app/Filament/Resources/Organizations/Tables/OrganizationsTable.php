<?php

namespace App\Filament\Resources\Organizations\Tables;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use App\Filament\Support\Avatar;
use App\Filament\Support\ListLayout;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\User;
use App\Services\StageService;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return ListLayout::apply($table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['jobs', 'contacts']))
            ->columns([
                ImageColumn::make('photo_path')->label('')->circular()->defaultImageUrl(fn ($record) => Avatar::url($record->name)),
                TextColumn::make('name')
                    ->label(Terminology::text(':Client name'))
                    ->color('primary')
                    ->url(fn ($record) => OrganizationResource::getUrl('view', ['record' => $record]))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('jobs_count')->label('Job count')->counts('jobs'),
                TextColumn::make('industry.name')->label('Industry')->toggleable(),
                TextColumn::make('location')->label('Location')->toggleable(),
                TextColumn::make('stage.name')
                    ->label('Stage')
                    ->badge()
                    ->formatStateUsing(fn ($state) => mb_strtoupper($state))
                    ->color('primary')
                    ->placeholder('—')
                    ->visible(fn () => Terminology::isAgency()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => strtoupper($state))
                    ->color(fn ($state) => $state === 'active' ? 'success' : 'gray')
                    ->visible(fn () => ! Terminology::isAgency()),
                TextColumn::make('owner.display_name')->label('Owner')->icon('heroicon-m-user-circle')->color('primary')->toggleable(),
                TextColumn::make('team.name')->label('Team')->icon('heroicon-m-user-circle')->color('primary')->listWithLineBreaks()->toggleable(),
                TextColumn::make('contacts_count')->label('Contacts')->counts('contacts')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('visibility')->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('website')->label('Website')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Created date')->dateTime()->sortable(),
                TextColumn::make('updated_at')->label('Updated')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('stage_id')
                    ->label('Stage')
                    ->options(fn () => OrganizationStage::query()->orderBy('position')->pluck('name', 'id'))
                    ->visible(fn () => Terminology::isAgency()),
                SelectFilter::make('industry_id')->label('Industry')->relationship('industry', 'name'),
                SelectFilter::make('location')->label('Location')->options(fn () => Organization::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location', 'location')),
                SelectFilter::make('owner_id')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])),
                SelectFilter::make('team')->label(Terminology::text(':Client team'))->relationship('team', 'name')->multiple(),
                SelectFilter::make('visibility')->options(Options::visibilityOptions()),
                SelectFilter::make('website')->label(Terminology::text(':Client website'))->options(fn () => Organization::query()->whereNotNull('website')->distinct()->orderBy('website')->pluck('website', 'website')),
                SelectFilter::make('created_at')->label(Terminology::text(':Client date'))->options(['today' => 'Today', 'week' => 'Last 7 days', 'month' => 'This month'])->query(fn ($query, array $state) => match ($state['value'] ?? null) {
                    'today' => $query->whereDate('organizations.created_at', today()), 'week' => $query->where('organizations.created_at', '>=', now()->subDays(7)), 'month' => $query->where('organizations.created_at', '>=', now()->startOfMonth()), default => $query
                }),
                SelectFilter::make('updated_at')->label('Updated')->options(['today' => 'Today', 'week' => 'Last 7 days'])->query(fn ($query, array $state) => match ($state['value'] ?? null) {
                    'today' => $query->whereDate('organizations.updated_at', today()), 'week' => $query->where('organizations.updated_at', '>=', now()->subDays(7)), default => $query
                }),
                SelectFilter::make('archived')
                    ->label('Archived')
                    ->options(['active' => 'Active', 'archived' => 'Archived'])
                    ->default('active')
                    ->query(fn ($query, array $state) => match ($state['value'] ?? 'active') {
                        'archived' => $query->where('organizations.is_archived', true),
                        'active' => $query->where('organizations.is_archived', false),
                        default => $query,
                    }),
                TernaryFilter::make('has_jobs')->label('Has jobs')->queries(
                    true: fn ($query) => $query->has('jobs'),
                    false: fn ($query) => $query->doesntHave('jobs'),
                )->visible(fn () => false),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('quickCreate')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.create'))
                    ->label('Create '.Terminology::organization())
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->modalHeading('Create '.Terminology::organization())
                    ->modalDescription('Keep jobs, contacts and guests organised under each '.mb_strtolower(Terminology::organization()).'.')
                    ->schema(OrganizationForm::quickCreate())
                    ->action(function (array $data) {
                        $organization = OrganizationForm::createFromQuick($data);

                        return redirect(OrganizationResource::getUrl('view', ['record' => $organization]));
                    }),
                ActionGroup::make([
                    Action::make('board')
                        ->label('Board view')
                        ->icon('heroicon-o-view-columns')
                        ->url(OrganizationResource::getUrl('board'))
                        ->visible(fn () => Terminology::isAgency()),
                ])->label('')->icon('heroicon-o-ellipsis-vertical')->visible(fn () => Terminology::isAgency()),
            ])
            ->recordActions([
                ViewAction::make()->label('View')->iconButton(),
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('moveStage')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.edit'))
                        ->label('Move Stage')
                        ->icon('heroicon-o-arrow-right-circle')
                        ->visible(fn () => Terminology::isAgency())
                        ->form([
                            Select::make('stage_id')
                                ->label('Stage')
                                ->options(fn () => OrganizationStage::query()->orderBy('position')->pluck('name', 'id'))
                                ->required(),
                        ])
                        ->action(function (Organization $record, array $data) {
                            $stage = OrganizationStage::query()->findOrFail($data['stage_id']);
                            app(StageService::class)->moveOrganization($record, $stage);
                        }),
                    Action::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.archive'))
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->requiresConfirmation()
                        ->action(function (Organization $record) {
                            $record->forceFill(['is_archived' => true])->save();
                        }),
                    Action::make('restore')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.archive'))
                        ->label('Restore')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->visible(fn (Organization $record) => $record->is_archived)
                        ->action(function (Organization $record) {
                            $record->forceFill(['is_archived' => false])->save();
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('archive')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.archive'))
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each(fn (Organization $record) => $record->forceFill(['is_archived' => true])->save())),
                    BulkAction::make('owner')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('organizations.transfer'))
                        ->label('Edit owner')
                        ->form([Select::make('owner_id')->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))->required()])
                        ->action(fn ($records, array $data) => $records->each(fn (Organization $record) => $record->forceFill(['owner_id' => $data['owner_id']])->save())),
                ]),
            ]), 'organizations');
    }
}
