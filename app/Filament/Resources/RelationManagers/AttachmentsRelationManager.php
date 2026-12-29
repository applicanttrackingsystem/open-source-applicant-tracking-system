<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\Attachment;
use App\Services\Transcriber;
use App\Support\OutsideServices;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Http\Client\ConnectionException;
use Throwable;

class AttachmentsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'attachments';

    protected static ?string $title = 'Attachments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('storage_path')
                ->label('File')
                ->disk(Attachment::DISK)
                ->directory('attachments')
                ->maxSize(20480)
                ->storeFileNamesIn('file_name')
                ->required()
                ->columnSpanFull(),
            Toggle::make('is_visible_to_guests')->label('Visible to guests')->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Attachments')
            ->emptyStateHeading('No attachments uploaded yet')
            ->emptyStateIcon('heroicon-o-paper-clip')
            ->columns([
                TextColumn::make('file_name')
                    ->label('File')
                    ->formatStateUsing(fn ($state, $record) => $state ?: basename((string) $record->storage_path))
                    ->url(fn (Attachment $record) => $record->url(), shouldOpenInNewTab: true),
                TextColumn::make('mime_type')->label('Type')->toggleable(),
                TextColumn::make('uploaded_at')->dateTime()->sortable(),
                IconColumn::make('is_visible_to_guests')->boolean()->label('Guest visible'),
            ])
            ->defaultSort('uploaded_at', 'desc')
            ->headerActions([
                CreateAction::make()->label('Upload file')->icon('heroicon-m-arrow-up-tray')->mutateFormDataUsing(function (array $data) {
                    $path = $data['storage_path'];
                    $data['file_name'] ??= basename((string) (is_array($path) ? reset($path) : $path));
                    $data['uploaded_by'] = auth()->id();
                    $data['account_id'] = auth()->user()->account_id;
                    $data['uploaded_at'] = now();

                    return $data;
                }),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->modalHeading(fn ($record) => $record->file_name ?: basename((string) $record->storage_path))
                    ->modalWidth('5xl')
                    ->modalContent(fn ($record) => view('filament.attachments.preview', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('transcript')
                    ->label('Transcript')
                    ->icon('heroicon-o-language')
                    ->iconButton()
                    ->visible(fn (Attachment $record): bool => filled($record->transcript))
                    ->modalDescription('Written by a computer and may be wrong. Listen to the recording before you decide anything.')
                    ->schema([TextEntry::make('transcript')->hiddenLabel()->copyable()])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('transcribe')
                    ->label('Turn into text')
                    ->icon('heroicon-o-language')
                    ->iconButton()
                    ->visible(fn (Attachment $record): bool => ! $this->isReadOnly() && $record->transcript === null && $record->isSound() && OutsideServices::transcribeReady(auth()->user()->account))
                    ->requiresConfirmation()
                    ->modalDescription(fn (): string => 'This sends the recording to '.Transcriber::service(auth()->user()->account).'. Make sure the person knows.')
                    ->action(function (Attachment $record): void {
                        try {
                            $text = app(Transcriber::class)->attachment($record, auth()->user()->account);
                            Notification::make()->title($text === '' ? 'Nothing was heard' : 'Text is ready')->body(str($text)->limit(300))->success()->send();
                        } catch (Throwable $exception) {
                            report($exception);
                            Notification::make()->title('No text made')->body($exception instanceof ConnectionException ? 'The service could not be reached.' : str($exception->getMessage())->limit(200))->warning()->send();
                        }
                    }),
                DeleteAction::make()->iconButton(),
            ]);
    }
}
