<?php

namespace App\Filament\Resources\Administration\UserGroups;

use App\Filament\Resources\Administration\UserGroups\Pages\ManageUserGroups;
use App\Filament\Support\AdministrationOnly;
use App\Models\UserGroup;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserGroupsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = UserGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/groups';

    protected static ?string $modelLabel = 'Group';

    protected static ?string $pluralModelLabel = 'Groups';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100),
            Select::make('members')->relationship('members', 'first_name')->getOptionLabelFromRecordUsing(fn ($record) => $record->displayName())->multiple()->preload()->native(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('members_count')->label('Members')->counts('members'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Group')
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
            'index' => ManageUserGroups::route('/'),
        ];
    }
}
