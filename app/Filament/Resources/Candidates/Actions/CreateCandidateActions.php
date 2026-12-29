<?php

namespace App\Filament\Resources\Candidates\Actions;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\Job;
use App\Services\CandidateIntake;
use App\Support\LocationSuggestions;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * The four ways to create candidates. On a job page the same dialogs also put
 * the new candidates into that job.
 */
class CreateCandidateActions
{
    private const RESUME_TYPES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/rtf',
        'text/rtf',
    ];

    public static function dialog(): Action
    {
        return Action::make('createCandidate')
            ->label('Create Candidate')
            ->icon('heroicon-o-plus')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.create'))
            ->modalHeading('Create Candidate')
            ->modalWidth('md')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cancel')
            ->extraModalFooterActions(self::options());
    }

    /**
     * @param  (Closure(): Job)|null  $job
     * @param  (Closure(): Folder)|null  $folder
     * @return array<int, Action>
     */
    public static function options(?Closure $job = null, ?Closure $folder = null): array
    {
        $allowed = fn (): bool => (bool) auth()->user()?->hasPermission('candidates.create');

        return [
            Action::make('candidateForm')
                ->label('Complete a form')
                ->icon('heroicon-o-document-text')
                ->visible($allowed)
                ->modalHeading('Create Candidate')
                ->modalSubmitActionLabel('Continue')
                ->modalWidth('2xl')
                ->schema([
                    TextInput::make('full_name')->label('Candidate name')->required()->maxLength(255),
                    TextInput::make('phone')->label('Phone number')->tel()->maxLength(50),
                    TextInput::make('email')->label('Email address')->email()->maxLength(255)
                        ->unique('candidates', 'email', modifyRuleUsing: fn ($rule) => $rule->where('account_id', auth()->user()->account_id)->whereNull('deleted_at')),
                    TextInput::make('location')->maxLength(255)->datalist(fn (): array => LocationSuggestions::all()),
                    Textarea::make('description')->rows(5),
                ])
                ->action(function (array $data) use ($job, $folder) {
                    $candidate = app(CandidateIntake::class)->create($data, $job ? $job() : null);

                    self::fileInto($folder, [$candidate]);

                    return $job || $folder ? null : redirect(CandidateResource::getUrl('view', ['record' => $candidate]));
                }),
            self::resumeAction('uploadResume', 'Upload a Resume', 'heroicon-o-document-arrow-up', false, $job, $folder),
            self::resumeAction('uploadResumes', 'Upload multiple Resumes', 'heroicon-o-document-duplicate', true, $job, $folder),
            Action::make('importCandidates')
                ->label('Import a JSON or CSV file')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->visible($allowed)
                ->modalSubmitActionLabel('Import')
                ->schema([
                    FileUpload::make('file')
                        ->label('JSON or CSV file')
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/json', 'application/vnd.ms-excel'])
                        ->maxSize(2048)
                        ->required()
                        ->helperText('Columns: full_name (required), email, phone, location, current_position, current_company, description. Up to '.CandidateIntake::IMPORT_LIMIT.' rows.'),
                ])
                ->action(function (array $data) use ($job, $folder): void {
                    $disk = Storage::disk('local');

                    try {
                        $result = app(CandidateIntake::class)->fromFile($disk->path($data['file']), $job ? $job() : null);
                        self::fileInto($folder, $result['created']);
                        self::report($result);
                    } finally {
                        $disk->delete($data['file']);
                    }
                }),
        ];
    }

    private static function resumeAction(string $name, string $label, string $icon, bool $multiple, ?Closure $job, ?Closure $folder = null): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.create'))
            ->modalSubmitActionLabel('Create')
            ->modalDescription('Name, email, phone and known skills are read from the file. Please check them afterwards.')
            ->schema([
                FileUpload::make('resumes')
                    ->label($multiple ? 'Resumes' : 'Resume')
                    ->disk(Attachment::DISK)
                    ->directory('resumes')
                    ->multiple($multiple)
                    ->maxFiles($multiple ? 20 : 1)
                    ->acceptedFileTypes(self::RESUME_TYPES)
                    ->maxSize(20480)
                    ->storeFileNamesIn('file_names')
                    ->required(),
            ])
            ->action(function (array $data) use ($multiple, $job, $folder) {
                $names = $multiple ? ($data['file_names'] ?? []) : [$data['resumes'] => $data['file_names'] ?? basename($data['resumes'])];
                $result = app(CandidateIntake::class)->fromResumes(array_values((array) $data['resumes']), $names, $job ? $job() : null);
                self::fileInto($folder, $result['created']);
                self::report($result);

                return ! $job && ! $folder && ! $multiple && $result['created'] !== []
                    ? redirect(CandidateResource::getUrl('view', ['record' => $result['created'][0]]))
                    : null;
            });
    }

    /** @param array<int, Candidate> $candidates */
    private static function fileInto(?Closure $folder, array $candidates): void
    {
        $folder?->__invoke()->candidates()->syncWithoutDetaching(array_column($candidates, 'id'));
    }

    /** @param array{created: array<int, mixed>, skipped: int} $result */
    private static function report(array $result): void
    {
        $count = count($result['created']);

        Notification::make()
            ->title($count.' candidate'.($count === 1 ? '' : 's').' created')
            ->body($result['skipped'] ? $result['skipped'].' skipped: email already exists or row is not valid.' : null)
            ->status($count ? 'success' : 'warning')
            ->send();
    }
}
