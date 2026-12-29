<?php

namespace App\Filament\Resources\Administration\Pipelines;

use App\Enums\KeyStage;
use App\Filament\Resources\Administration\Pipelines\Pages\ManagePipelines;
use App\Filament\Support\AdministrationOnly;
use App\Models\JobPipeline;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PipelinesResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = JobPipeline::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/pipelines';

    protected static ?string $modelLabel = 'Pipeline';

    protected static ?string $pluralModelLabel = 'Job pipelines';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100),
            Toggle::make('is_default')->label('Default pipeline'),
            Repeater::make('stages')
                ->relationship('stages')
                ->orderColumn('position')
                ->schema([
                    TextInput::make('name')->label('Stage name')->required()->maxLength(100),
                    Select::make('key_stage')->label('Counts as')->options(KeyStage::options())->default('none')->required()->native(false),
                ])
                ->columns(2)
                ->addActionLabel('Add stage')
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                IconColumn::make('is_default')->label('Default')->boolean(),
                TextColumn::make('stages.name')->label('Stages')->badge()->color('gray')->listWithLineBreaks(),
                TextColumn::make('jobs_count')->label('Jobs')->counts('jobs'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Pipeline')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(function (array $data): array {
                        $data['account_id'] = auth()->user()->account_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([

                    EditAction::make(),
                    DeleteAction::make()->visible(fn ($record): bool => ! $record->is_default),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePipelines::route('/'),
        ];
    }
}
