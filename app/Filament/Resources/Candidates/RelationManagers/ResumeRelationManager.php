<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Resources\RelationManagers\AttachmentsRelationManager;
use App\Models\Attachment;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ResumeRelationManager extends AttachmentsRelationManager
{
    protected static string $relationship = 'attachments';

    protected static ?string $title = 'Resume';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('storage_path')
                ->label('Resume')
                ->disk(Attachment::DISK)
                ->directory('resumes')
                ->storeFileNamesIn('file_name')
                ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/rtf'])
                ->maxSize(20480)
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->heading(null)
            ->headerActions([
                CreateAction::make()
                    ->label('Upload resume')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => $this->getOwnerRecord()->attachments()->where('kind', 'resume')->exists())
                    ->mutateFormDataUsing(function (array $data) {
                        $path = $data['storage_path'];
                        $data['file_name'] ??= basename((string) (is_array($path) ? reset($path) : $path));
                        $data['kind'] = 'resume';
                        $data['uploaded_by'] = auth()->id();
                        $data['account_id'] = auth()->user()->account_id;
                        $data['uploaded_at'] = now();

                        return $data;
                    }),
            ])
            ->modifyQueryUsing(fn ($query) => $query->where('kind', 'resume'))
            ->emptyStateIcon('heroicon-o-cloud-arrow-up')
            ->emptyStateHeading('No resume on file')
            ->emptyStateDescription('Supported file types (max 20MB): .pdf, .doc, .docx, .rtf')
            ->emptyStateActions([
                CreateAction::make('uploadResume')
                    ->label('Upload a resume')
                    ->mutateFormDataUsing(function (array $data) {
                        $path = $data['storage_path'];
                        $data['file_name'] ??= basename((string) (is_array($path) ? reset($path) : $path));
                        $data['kind'] = 'resume';
                        $data['uploaded_by'] = auth()->id();
                        $data['account_id'] = auth()->user()->account_id;
                        $data['uploaded_at'] = now();

                        return $data;
                    }),
            ]);
    }
}
