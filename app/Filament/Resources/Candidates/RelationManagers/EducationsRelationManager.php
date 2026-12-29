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
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EducationsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'educations';

    protected static ?string $title = 'Education';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('school')
                ->label('School')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The School field is required']),
            Select::make('degree')
                ->label('Degree')
                ->options(Options::degrees())
                ->required()
                ->native(false)
                ->validationMessages(['required' => 'The Degree field is required']),
            TextInput::make('specialization')->label('Specialization')->maxLength(255),
            DatePicker::make('start_date')->label('Start date'),
            DatePicker::make('end_date')->label('End date'),
            TextInput::make('final_grade')->label('Final grade')->maxLength(50),
            TextInput::make('score_type')->label('Score type')->maxLength(50),
            TextInput::make('location')->label('Location')->maxLength(255),
            Textarea::make('description')->label('Description')->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('school')
            ->columns([
                TextColumn::make('school')->weight('bold'),
                TextColumn::make('degree')->formatStateUsing(fn ($state) => Options::degrees()[$state] ?? $state),
                TextColumn::make('specialization')->placeholder('—'),
                TextColumn::make('start_date')->date()->placeholder('—'),
                TextColumn::make('end_date')->date()->placeholder('—'),
                TextColumn::make('final_grade')->placeholder('—')->toggleable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
