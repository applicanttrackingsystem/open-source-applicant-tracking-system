<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Interview\MeetingNotes;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NotesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'notes';

    protected static ?string $title = 'Notes';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')
                ->label('Note')
                ->helperText('Write @ and a colleague\'s full name to notify them.')
                ->required()
                ->rows(4)
                ->columnSpanFull(),
            Select::make('visibility')
                ->options(Options::visibilityOptions())
                ->default('private')
                ->helperText('Guests only ever see Public notes. Colleagues who can open this record see all of them.')
                ->required()
                ->native(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('body')
            ->columns([
                TextColumn::make('body')->wrap()->limit(120),
                TextColumn::make('visibility')->badge()->color(fn (string $state) => match ($state) {
                    'public' => 'success',
                    'team' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('author.displayName')->label('By')->placeholder('System'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right')
            ->emptyStateHeading('You have not created any notes yet')
            ->emptyStateDescription('All notes will be displayed on this page once the first note has been noted.')
            ->emptyStateActions([
                CreateAction::make('createFromEmpty')->label('Add Note')->icon('heroicon-o-plus')->mutateFormDataUsing(function (array $data) {
                    $data['created_by'] = auth()->id();
                    $data['account_id'] = auth()->user()->account_id;

                    return $data;
                }),
            ])
            ->headerActions([
                MeetingNotes::action()->authorize(fn (): bool => ! $this->isReadOnly()),
                CreateAction::make()->label('Add Note')->icon('heroicon-o-plus')->visible(fn (): bool => $this->getRelationship()->exists())->mutateFormDataUsing(function (array $data) {
                    $data['created_by'] = auth()->id();
                    $data['account_id'] = auth()->user()->account_id;

                    return $data;
                }),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }
}
