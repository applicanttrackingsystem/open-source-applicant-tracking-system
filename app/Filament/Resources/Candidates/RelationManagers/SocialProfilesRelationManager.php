<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\CandidateSocialProfile;
use App\Services\GithubProfiles;
use App\Support\FeatureFlags;
use App\Support\Options;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Throwable;

class SocialProfilesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'socialProfiles';

    protected static ?string $title = 'Social';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('network')->label('Network')->options(Options::socialNetworks())->required()->native(false),
            TextInput::make('url')
                ->label('Profile URL')
                ->url()
                ->required()
                ->maxLength(500)
                ->validationMessages(['url' => 'The Profile URL field is not a valid URL']),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->emptyStateIcon('heroicon-o-magnifying-glass-circle')
            ->emptyStateHeading('No social profiles linked yet')
            ->emptyStateDescription('Add the public profile URLs of this candidate, such as LinkedIn or GitHub, to keep their details in one place.')
            ->emptyStateActions([CreateAction::make('createFromEmpty')->label('Add profile manually')->icon('heroicon-o-plus')])
            ->columns([
                TextColumn::make('network')->badge(),
                TextColumn::make('url')->label('Profile')->url(fn ($record) => $record->url, shouldOpenInNewTab: true)->limit(60),
                TextColumn::make('details')->label('From GitHub')->wrap()->placeholder('—')->state(fn (CandidateSocialProfile $record): ?string => ($found = $record->enriched_json) ? collect([
                    ($found['repositories'] ?? 0).' projects', ($found['followers'] ?? 0).' followers', implode(', ', array_slice(array_keys($found['languages'] ?? []), 0, 6)), $found['bio'] ?? null,
                ])->filter()->implode(' · ') : null),
            ])
            ->headerActions([CreateAction::make()->label('Add profile')->icon('heroicon-o-plus')->visible(fn (): bool => $this->getRelationship()->exists())])
            ->recordActions([
                Action::make('enrich')->label('Get details')->icon('heroicon-o-arrow-path')
                    ->visible(fn (CandidateSocialProfile $record): bool => ! $this->isReadOnly() && FeatureFlags::enabled('profile_enrichment') && GithubProfiles::login($record->url) !== null)
                    ->requiresConfirmation()->modalDescription('Reads the public GitHub page, fills empty fields, and adds skills you already keep in your skill list. Nothing filled in is changed.')
                    ->action(function (CandidateSocialProfile $record): void {
                        try {
                            $added = app(GithubProfiles::class)->enrich($record);
                            Notification::make()->title('Profile read')->body($added === [] ? 'Nothing was missing.' : 'Added: '.implode(', ', $added))->success()->send();
                        } catch (Throwable $exception) {
                            Notification::make()->title('Not possible')->body(str($exception->getMessage())->limit(200))->warning()->send();
                        }
                    }),
                EditAction::make()->iconButton(), DeleteAction::make()->iconButton()]);
    }
}
