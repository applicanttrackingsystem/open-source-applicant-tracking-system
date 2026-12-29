<?php

namespace App\Filament\Resources\Jobs\Schemas;

use App\Support\Options;
use App\Support\Terminology;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('Job Details')
                    ->columns(1)
                    ->inlineLabel()
                    ->schema([
                        TextEntry::make('reference')->label('Reference')->badge()->copyable(),
                        TextEntry::make('position_name')->label('Position name')->weight('bold'),
                        TextEntry::make('organization.name')->label(Terminology::organization()),
                        TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => $state?->label() ?? '—')->color(fn ($state) => $state?->color()),
                        TextEntry::make('location')->placeholder('—'),
                        TextEntry::make('is_remote')->label('Remote')->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
                        TextEntry::make('office_address')->label('Office address')->placeholder('—'),
                        TextEntry::make('headcount')->label('Headcount'),
                        TextEntry::make('experience_level')->label('Experience level')->placeholder('—'),
                        TextEntry::make('industry.name')->label('Industry')->placeholder('—'),
                        TextEntry::make('contract_type')->label('Contract details')->formatStateUsing(fn ($state) => Options::contractTypes()[$state] ?? $state)->placeholder('—'),
                        TextEntry::make('open_date')->label('Open date')->date()->placeholder('—'),
                        TextEntry::make('expected_close_date')->label('Expected close date')->date()->placeholder('—'),
                        TextEntry::make('close_date')->label('Close date')->date()->placeholder('—'),
                        TextEntry::make('owner.display_name')->label('Owner')->placeholder('—'),
                    ]),
                Section::make('Salary')
                    ->columns(1)
                    ->inlineLabel()
                    ->schema([
                        TextEntry::make('min_salary')->label('Minimum salary')->money(fn ($record) => $record->currency ?: 'USD')->placeholder('Negotiable'),
                        TextEntry::make('max_salary')->label('Maximum salary')->money(fn ($record) => $record->currency ?: 'USD')->placeholder('Negotiable'),
                        TextEntry::make('currency')->placeholder('—'),
                        TextEntry::make('salary_frequency')->label('Frequency')->formatStateUsing(fn ($state) => Options::salaryFrequencies()[$state] ?? $state)->placeholder('—'),
                    ]),
                Section::make('Description')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('description')->hiddenLabel()->html()->placeholder('No description added yet'),
                    ]),
                Section::make('Package details')
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('package_details')->hiddenLabel()->html()->placeholder('No package details added yet'),
                    ]),
                Section::make('Requirements')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('requirements')->hiddenLabel()->html()->placeholder('No requirements added yet'),
                    ]),
            ])->columnSpanFull(),
        ]);
    }
}
