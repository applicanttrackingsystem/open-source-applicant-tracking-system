<?php

namespace App\Filament\Resources\Administration\DropReasons;

use App\Filament\Resources\Administration\DropReasons\Pages\ManageDropReasons;
use App\Filament\Support\AdministrationOnly;
use App\Models\DropReason;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DropReasonsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = DropReason::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedXCircle;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/drop-reasons';

    protected static ?string $modelLabel = 'Drop reason';

    protected static ?string $pluralModelLabel = 'Drop reasons';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Drop reason')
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
            'index' => ManageDropReasons::route('/'),
        ];
    }
}
