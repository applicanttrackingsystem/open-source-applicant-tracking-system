<?php

namespace App\Filament\Resources\Administration\EmailTemplates;

use App\Filament\Resources\Administration\EmailTemplates\Pages\ManageEmailTemplates;
use App\Models\EmailTemplate;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmailTemplatesResource extends Resource
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('email_templates.view');
    }

    protected static ?string $model = EmailTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/email-templates';

    protected static ?string $modelLabel = 'Email template';

    protected static ?string $pluralModelLabel = 'Email templates';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('subject')->required()->maxLength(255),
            Textarea::make('body')->rows(8)->required()->columnSpanFull(),
            Toggle::make('is_shared')->label('Shared with team')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('subject')->limit(50),
                IconColumn::make('is_shared')->label('Shared')->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Email template')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(function (array $data): array {
                        $data['account_id'] = auth()->user()->account_id;
                        $data['created_by'] = auth()->id();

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
            'index' => ManageEmailTemplates::route('/'),
        ];
    }
}
