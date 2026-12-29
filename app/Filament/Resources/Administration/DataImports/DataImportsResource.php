<?php

namespace App\Filament\Resources\Administration\DataImports;

use App\Filament\Resources\Administration\DataImports\Pages\ManageDataImports;
use App\Filament\Support\AdministrationOnly;
use App\Models\Attachment;
use App\Models\DataImport;
use App\Services\DataImporter;
use App\Support\Terminology;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DataImportsResource extends Resource
{
    use AdministrationOnly;

    protected static ?string $model = DataImport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'administration/data-imports';

    protected static ?string $modelLabel = 'Import';

    protected static ?string $pluralModelLabel = 'Data import';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('file_name')->label('File')->weight('bold')->searchable()->placeholder('—'),
                TextColumn::make('kind')->label('Type')->badge()->formatStateUsing(fn (string $state): string => DataImporter::kinds()[$state] ?? $state),
                TextColumn::make('status')->badge()->color(fn (string $state): string => ['done' => 'success', 'failed' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('row_count')->label('Rows')->placeholder('—'),
                TextColumn::make('created_count')->label('Added')->placeholder('—'),
                TextColumn::make('skipped_count')->label('Skipped')->placeholder('—'),
                TextColumn::make('created_at')->label('Imported')->dateTime(),
            ])
            ->emptyStateHeading('No imports yet')
            ->emptyStateDescription('Download a template, fill it in and upload it here.')
            ->headerActions([
                Action::make('upload')->label('Upload file')->icon('heroicon-o-arrow-up-tray')
                    ->modalDescription('Records that already exist are skipped, never changed. At most 1,000 rows. Automations and webhooks stay quiet during an import.')
                    ->schema([
                        Select::make('kind')->label('What is in it?')->options(DataImporter::kinds())->required()->native(false)->live(),
                        FileUpload::make('file')->label('CSV or JSON file')->visible(fn (Get $get): bool => filled($get('kind')) && $get('kind') !== 'resumes')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/json'])
                            ->disk(Attachment::DISK)->directory('imports')->visibility('private')->maxSize(20480)->storeFileNamesIn('file_names')->required(),
                        FileUpload::make('files')->label('Resumes')->visible(fn (Get $get): bool => $get('kind') === 'resumes')->multiple()->maxFiles(50)
                            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                            ->disk(Attachment::DISK)->directory('attachments/candidates')->visibility('private')->maxSize(20480)->storeFileNamesIn('files_names')->required(),
                    ])
                    ->modalSubmitActionLabel('Import')
                    ->action(function (array $data): void {
                        $resumes = $data['kind'] === 'resumes';
                        $names = $data[$resumes ? 'files_names' : 'file_names'] ?? [];
                        $paths = $resumes ? array_values($data['files']) : [$data['file']];
                        $import = app(DataImporter::class)->run($data['kind'], $paths, is_array($names) ? $names : [$paths[0] => $names]);
                        $note = Notification::make()->title($import->status === 'done' ? "Added {$import->created_count}, skipped {$import->skipped_count}" : 'Import failed')->body($import->status === 'failed' ? $import->error_log : null);
                        ($import->status === 'done' ? $note->success() : $note->danger())->send();
                    }),
                Action::make('template')->label('Download template')->icon('heroicon-o-document-arrow-down')->color('gray')
                    ->schema([Select::make('kind')->label('For')->options(array_intersect_key(DataImporter::kinds(), DataImporter::COLUMNS))->required()->native(false)])
                    ->modalSubmitActionLabel('Download')
                    ->action(fn (array $data) => response()->streamDownload(function () use ($data): void {
                        $columns = array_map(fn (string $column): string => $column === 'client' ? Str::snake(Str::lower(Terminology::organization())) : $column, DataImporter::COLUMNS[$data['kind']]);
                        echo implode(',', $columns)."\n";
                    }, $data['kind'].'-template.csv', ['Content-Type' => 'text/csv'])),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('problems')->label('Skipped rows')->icon('heroicon-o-exclamation-triangle')->visible(fn (DataImport $record): bool => filled($record->error_log))
                        ->fillForm(fn (DataImport $record): array => ['log' => $record->error_log])
                        ->schema([Textarea::make('log')->hiddenLabel()->rows(12)->readOnly()])
                        ->modalSubmitAction(false)->modalCancelActionLabel('Close'),
                    Action::make('download')->label('Download file')->icon('heroicon-o-arrow-down-tray')
                        ->visible(fn (DataImport $record): bool => filled($record->file_path) && Storage::disk(Attachment::DISK)->exists($record->file_path))
                        ->action(fn (DataImport $record) => Storage::disk(Attachment::DISK)->download($record->file_path, $record->file_name)),
                    DeleteAction::make()->modalDescription('Removes this line and its file. The imported records stay.')
                        ->after(fn (DataImport $record) => $record->file_path ? Storage::disk(Attachment::DISK)->delete($record->file_path) : null),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDataImports::route('/'),
        ];
    }
}
