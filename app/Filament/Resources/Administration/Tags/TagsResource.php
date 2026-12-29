<?php

namespace App\Filament\Resources\Administration\Tags;

use App\Filament\Resources\Administration\Tags\Pages\ManageTags;
use App\Filament\Support\AdministrationOnly;
use App\Models\Tag;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TagsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = Tag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/tags';

    protected static ?string $modelLabel = 'Tag';

    protected static ?string $pluralModelLabel = 'Tags';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entity_type')->label('Used on')->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => Terminology::organization(), 'contact' => 'Contact'])->required()->native(false),
            TextInput::make('name')->required()->maxLength(100),
            ColorPicker::make('color'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('entity_type')->label('Used on')->badge(),
                ColorColumn::make('color'),
            ])
            ->filters([
                SelectFilter::make('entity_type')->label('Used on')->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => 'Organization', 'contact' => 'Contact']),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Tag')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(function (array $data): array {
                        $data['account_id'] = auth()->user()->account_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([

                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTags::route('/'),
        ];
    }
}
