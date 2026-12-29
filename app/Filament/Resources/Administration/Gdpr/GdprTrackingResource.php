<?php

namespace App\Filament\Resources\Administration\Gdpr;

use App\Filament\Resources\Administration\Gdpr\Pages\ManageGdprTracking;
use App\Filament\Support\AdministrationOnly;
use App\Models\Candidate;
use App\Support\Options;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GdprTrackingResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = Candidate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/gdpr';

    protected static ?string $modelLabel = 'Candidate';

    protected static ?string $pluralModelLabel = 'GDPR tracking';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label('Candidate')->weight('bold')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->copyable()->placeholder('—'),
                TextColumn::make('gdpr_consent')->label('GDPR consent')->badge()->sortable(),
                TextColumn::make('gdpr_consent_date')->label('Consent date')->date()->sortable()->placeholder('—'),
                TextColumn::make('email_consent')->label('Email consent')->badge(),
            ])
            ->filters([
                SelectFilter::make('gdpr_consent')->label('GDPR consent')->options(Options::gdprConsents()),
                SelectFilter::make('email_consent')->label('Email consent')->options(Options::consents()),
            ])
            ->defaultSort('gdpr_consent_date', 'desc')
            ->toolbarActions([
                BulkActionGroup::make(collect(Options::gdprConsents())->map(fn (string $label, string $value) => BulkAction::make("mark_{$value}")
                    ->label("Mark as {$label}")
                    ->requiresConfirmation()
                    ->action(fn ($records) => $records->each->update(['gdpr_consent' => $value, 'gdpr_consent_date' => now()]))
                    ->deselectRecordsAfterCompletion()
                )->values()->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGdprTracking::route('/')];
    }
}
