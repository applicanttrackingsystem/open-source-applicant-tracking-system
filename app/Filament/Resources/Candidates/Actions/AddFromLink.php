<?php

namespace App\Filament\Resources\Candidates\Actions;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Services\CandidateIntake;
use App\Services\ProfileLinks;
use App\Services\ResumeParser;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Storage;

/** Saves someone found on LinkedIn or a similar site from the address of their profile. */
class AddFromLink
{
    public static function make(): Action
    {
        return Action::make('addFromLink')->label('Add from link')->icon('heroicon-o-link')->modalWidth('xl')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('candidates.create'))
            ->modalDescription('Paste the address of a profile. The name comes from the address, so check it. The page itself is not read: LinkedIn does not allow that. Tell the person where you found them.')
            ->schema([
                TextInput::make('url')->label('Profile address')->placeholder('linkedin.com/in/jane-doe')->required()->maxLength(500)->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => blank($get('full_name')) ? $set('full_name', ProfileLinks::read($state)['name'] ?? null) : null)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (ProfileLinks::read($value) === null) {
                            $fail('Use the address of a person on LinkedIn, GitHub, Behance or Dribbble.');
                        }
                    }),
                TextInput::make('full_name')->label('Name')->required()->maxLength(255),
                TextInput::make('current_position')->label('Position')->maxLength(255),
                TextInput::make('current_company')->label('Company')->maxLength(255),
                TextInput::make('location')->maxLength(255),
                FileUpload::make('resume')->label('Profile as PDF (optional)')->disk(Attachment::DISK)->directory('resumes')
                    ->acceptedFileTypes(['application/pdf'])->maxSize(20480)->storeFileNamesIn('resume_name')
                    ->helperText('On LinkedIn choose More > Save to PDF. Contact details and known skills are read from it on this server.'),
            ])
            ->modalSubmitActionLabel('Add candidate')
            ->action(function (array $data) {
                $link = ProfileLinks::read($data['url']);
                $disk = Storage::disk(Attachment::DISK);
                $file = $data['resume'] ?? null;
                $parser = app(ResumeParser::class);
                $details = $file ? $parser->parse($parser->text($disk->path($file)), $data['resume_name'] ?? basename($file)) : [];
                $known = ProfileLinks::known($link['url'])
                    ?? (filled($details['email'] ?? null) ? Candidate::query()->where('email', $details['email'])->first() : null);

                if ($known) {
                    $file && $disk->delete($file);
                    Notification::make()->title($known->full_name.' is already on file')->warning()->send();

                    return redirect(CandidateResource::getUrl('view', ['record' => $known]));
                }

                $candidate = app(CandidateIntake::class)->create([
                    'full_name' => $data['full_name'],
                    'current_position' => $data['current_position'] ?? null,
                    'current_company' => $data['current_company'] ?? null,
                    'location' => $data['location'] ?? null,
                    'email' => $details['email'] ?? null,
                    'phone' => $details['phone'] ?? null,
                    'source' => $link['source'],
                    'gdpr_consent' => 'pending',
                ]);
                $candidate->socialProfiles()->create(['network' => $link['network'], 'url' => $link['url']]);
                $candidate->skills()->syncWithoutDetaching($details['skill_ids'] ?? []);

                if ($file) {
                    $candidate->attachments()->create([
                        'account_id' => $candidate->account_id, 'kind' => 'resume', 'file_name' => $data['resume_name'] ?? 'profile.pdf',
                        'storage_path' => $file, 'uploaded_by' => auth()->id(), 'uploaded_at' => now(),
                    ]);
                }

                Notification::make()->title($candidate->full_name.' was added')->success()->send();

                return redirect(CandidateResource::getUrl('view', ['record' => $candidate]));
            });
    }
}
