<?php

namespace App\Filament\Resources\Administration\CustomFields;

use App\Filament\Resources\Administration\CustomFields\Pages\ManageCustomFields;
use App\Filament\Support\AdministrationOnly;
use App\Models\CustomFieldDefinition;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomFieldsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = CustomFieldDefinition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/custom-fields';

    protected static ?string $modelLabel = 'Custom field';

    protected static ?string $pluralModelLabel = 'Custom fields';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entity_type')->label('Applies to')->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => Terminology::organization(), 'contact' => 'Contact', 'match' => 'Match'])->required()->native(false),
            TextInput::make('category')->maxLength(100),
            TextInput::make('name')->required()->maxLength(100),
            Select::make('field_type')->label('Field type')->options(['text' => 'Text', 'textarea' => 'Long text', 'number' => 'Number', 'date' => 'Date', 'select' => 'Dropdown', 'checkbox' => 'Checkbox'])->required()->native(false),
            Textarea::make('description')->rows(2)->columnSpanFull(),
            Toggle::make('is_required')->label('Required'),
            Toggle::make('show_on_creation_form')->label('Show on creation form'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('entity_type')->label('Applies to')->badge(),
                TextColumn::make('field_type')->label('Type')->badge()->color('gray'),
                IconColumn::make('is_required')->label('Required')->boolean(),
            ])
            ->filters([
                SelectFilter::make('entity_type')->label('Applies to')->options(['candidate' => 'Candidate', 'job' => 'Job', 'organization' => 'Organization', 'contact' => 'Contact', 'match' => 'Match']),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Custom field')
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
            'index' => ManageCustomFields::route('/'),
        ];
    }
}
