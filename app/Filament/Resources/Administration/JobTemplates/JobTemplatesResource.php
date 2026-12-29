<?php

namespace App\Filament\Resources\Administration\JobTemplates;

use App\Filament\Resources\Administration\JobTemplates\Pages\ManageJobTemplates;
use App\Filament\Support\AdministrationOnly;
use App\Models\JobTemplate;
use App\Support\Options;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JobTemplatesResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = JobTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/job-templates';

    protected static ?string $modelLabel = 'Job template';

    protected static ?string $pluralModelLabel = 'Job templates';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Template name')->required()->maxLength(150)->columnSpanFull(),
            TextInput::make('template_json.position_name')->label('Position name')->maxLength(255),
            TextInput::make('template_json.headcount')->label('Headcount')->numeric()->minValue(1),
            Select::make('template_json.contract_type')->label('Contract details')->options(Options::contractTypes())->native(false),
            TextInput::make('template_json.experience_level')->label('Experience level')->maxLength(50),
            TextInput::make('template_json.location')->label('Location')->maxLength(255),
            RichEditor::make('template_json.description')->label('Description')->columnSpanFull(),
            RichEditor::make('template_json.requirements')->label('Requirements')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold')->searchable(),
                TextColumn::make('template_json.position_name')->label('Position name')->placeholder('—'),
                TextColumn::make('created_at')->label('Created')->since(),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Create Job template')
                    ->icon('heroicon-o-plus')
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'account_id' => auth()->user()->account_id]),
            ])
            ->recordActions([
                ActionGroup::make([EditAction::make(), DeleteAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJobTemplates::route('/'),
        ];
    }
}
