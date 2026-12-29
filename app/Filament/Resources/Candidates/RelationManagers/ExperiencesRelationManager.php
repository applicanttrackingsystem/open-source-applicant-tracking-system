<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExperiencesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'experiences';

    protected static ?string $title = 'Experience';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('job_title')
                ->label('Position name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Position name field is required']),
            TextInput::make('employer')
                ->label('Employer')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Employer field is required']),
            TextInput::make('location')->label('Location')->maxLength(255),
            DatePicker::make('start_date')->label('Start date'),
            Toggle::make('is_current')->label('Current company')->live(),
            DatePicker::make('end_date')
                ->label('End date')
                ->disabled(fn (Get $get) => (bool) $get('is_current')),
            TextInput::make('salary')->label('Salary')->numeric()->minValue(0),
            Select::make('salary_currency')->label('Currency')->options(Options::currencies())->default('USD')->native(false),
            Select::make('salary_frequency')->label('Frequency')->options(Options::salaryFrequencies())->native(false),
            Textarea::make('description')->label('Description')->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('job_title')
            ->columns([
                TextColumn::make('job_title')->label('Position')->weight('bold'),
                TextColumn::make('employer')->label('Employer'),
                TextColumn::make('start_date')->date()->placeholder('—'),
                TextColumn::make('end_date')->date()->placeholder('—'),
                IconColumn::make('is_current')->boolean()->label('Current'),
                TextColumn::make('description')->limit(40)->toggleable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
