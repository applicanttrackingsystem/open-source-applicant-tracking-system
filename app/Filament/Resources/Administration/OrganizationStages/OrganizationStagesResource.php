<?php

namespace App\Filament\Resources\Administration\OrganizationStages;

use App\Filament\Resources\Administration\OrganizationStages\Pages\ManageOrganizationStages;
use App\Filament\Support\AdministrationOnly;
use App\Models\OrganizationStage;
use App\Support\Terminology;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class OrganizationStagesResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = OrganizationStage::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/organization-stages';

    protected static ?string $modelLabel = 'Stage';

    public static function getPluralModelLabel(): string
    {
        return Terminology::organization().' stages';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()->maxLength(100)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('organizations_count')->label('In this stage')->counts('organizations'),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->headerActions([
                CreateAction::make()->label('Create Stage')->icon('heroicon-o-plus')
                    ->mutateDataUsing(fn (array $data): array => $data + ['account_id' => auth()->user()->account_id, 'position' => (int) OrganizationStage::query()->max('position') + 1]),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()->before(function (OrganizationStage $record, DeleteAction $action): void {
                        // The history of past moves points at the stage and must stay readable.
                        $used = $record->organizations()->withoutGlobalScopes()->exists()
                            || DB::table('organizations_stage_history')->where('to_stage_id', $record->id)->exists();

                        if ($used) {
                            Notification::make()->title('This stage is in use')->body('Records are in it or passed through it. Rename it instead.')->danger()->send();
                            $action->halt();
                        }
                    }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrganizationStages::route('/')];
    }
}
