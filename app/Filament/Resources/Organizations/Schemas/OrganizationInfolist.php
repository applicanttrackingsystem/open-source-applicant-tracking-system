<?php

namespace App\Filament\Resources\Organizations\Schemas;

use App\Support\Terminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrganizationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make(Terminology::organization().' Details')
                    ->columns(1)
                    ->inlineLabel()
                    ->schema([
                        TextEntry::make('name')->label('Name')->weight('bold'),
                        TextEntry::make('industry.name')->label('Industry')->placeholder('—'),
                        TextEntry::make('website')->label('Website')->url(fn ($record) => $record->website)->placeholder('—'),
                        TextEntry::make('location')->placeholder('—'),
                        TextEntry::make('stage.name')
                            ->label('Stage')
                            ->badge()
                            ->placeholder('—')
                            ->visible(fn () => Terminology::isAgency()),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn ($state) => strtoupper((string) $state))
                            ->visible(fn () => ! Terminology::isAgency()),
                        TextEntry::make('visibility')->badge(),
                        TextEntry::make('owner.display_name')->label('Owner')->placeholder('—'),
                        TextEntry::make('created_at')->label('Created')->dateTime(),
                    ]),
                Section::make('Description')
                    ->schema([
                        TextEntry::make('description')
                            ->hiddenLabel()
                            ->html()
                            ->placeholder('No description added yet'),
                    ]),
            ])->columnSpanFull(),
        ]);
    }
}
