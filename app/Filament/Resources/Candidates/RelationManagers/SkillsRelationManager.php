<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\Skill;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SkillsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'skills';

    protected static ?string $title = 'Skills';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Skill')->required()->maxLength(100),
            TextInput::make('rating')->label('Rating')->numeric()->minValue(1)->maxValue(10),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Skill')->weight('bold')->searchable(),
                TextColumn::make('pivot.rating')->label('Rating')->badge()->placeholder('—'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Add skill')
                    ->recordSelectOptionsQuery(fn ($query) => $query->where('account_id', auth()->user()->account_id))
                    ->preloadRecordSelect()
                    ->form(fn (AttachAction $action) => [
                        $action->getRecordSelect(),
                        TextInput::make('rating')->numeric()->minValue(1)->maxValue(10)->label('Rating'),
                    ]),
                CreateAction::make()
                    ->label('New skill')
                    ->using(function (array $data, RelationManager $livewire) {
                        $skill = Skill::query()->firstOrCreate(
                            ['account_id' => auth()->user()->account_id, 'name' => $data['name']],
                            ['name' => $data['name']],
                        );
                        $livewire->getOwnerRecord()->skills()->syncWithoutDetaching([$skill->id => ['rating' => $data['rating'] ?? null]]);

                        return $skill;
                    }),
            ])
            ->recordActions([DeleteAction::make()->label('Remove')]);
    }
}
