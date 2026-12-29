<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Job;
use App\Support\RecordEvents;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Every way a candidate gets in: a short form, resume files, or a CSV or JSON
 * file. A record whose email is already known is skipped, never overwritten.
 */
class CandidateIntake
{
    public const IMPORT_LIMIT = 1000;

    private const COLUMNS = ['full_name', 'email', 'phone', 'location', 'current_position', 'current_company', 'description'];

    /** @param array<string, mixed> $data */
    public function create(array $data, ?Job $job = null): Candidate
    {
        $candidate = Candidate::query()->create($data + [
            'source' => 'Sourced via Form',
            'owner_id' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        $this->attachToJob($candidate, $job);

        return $candidate;
    }

    /**
     * @param  array<int, string>  $paths  files on the attachment disk
     * @param  array<string, string>  $names  original file name by stored path
     * @return array{created: array<int, Candidate>, skipped: int}
     */
    public function fromResumes(array $paths, array $names = [], ?Job $job = null): array
    {
        $parser = app(ResumeParser::class);
        $disk = Storage::disk(Attachment::DISK);
        $created = [];
        $skipped = 0;

        foreach ($paths as $path) {
            $fileName = $names[$path] ?? basename($path);
            $details = $parser->parse($parser->text($disk->path($path)), $fileName);

            if ($this->isKnown($details['email'])) {
                $disk->delete($path);
                $skipped++;

                continue;
            }

            $candidate = $this->create(Arr::except($details, 'skill_ids'), $job);
            $candidate->skills()->syncWithoutDetaching($details['skill_ids']);
            $candidate->attachments()->create([
                'account_id' => $candidate->account_id,
                'kind' => 'resume',
                'file_name' => $fileName,
                'storage_path' => $path,
                'uploaded_by' => auth()->id(),
                'uploaded_at' => now(),
            ]);

            $created[] = $candidate;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** @return array{created: array<int, Candidate>, skipped: int} */
    public function fromFile(string $absolutePath, ?Job $job = null): array
    {
        // A file of a thousand people must not set off a thousand emails.
        return RecordEvents::quietly(fn (): array => $this->importRows($absolutePath, $job));
    }

    /** @return array{created: array<int, Candidate>, skipped: int} */
    private function importRows(string $absolutePath, ?Job $job): array
    {
        $created = [];
        $skipped = 0;

        foreach (array_slice($this->rows($absolutePath), 0, self::IMPORT_LIMIT) as $row) {
            $data = [];

            foreach ($row as $key => $value) {
                $key = Str::snake(Str::lower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $key))));
                $key = ['name' => 'full_name', 'candidate_name' => 'full_name', 'position' => 'current_position', 'company' => 'current_company'][$key] ?? $key;

                if (in_array($key, self::COLUMNS, true) && is_scalar($value) && trim((string) $value) !== '') {
                    $data[$key] = trim((string) $value);
                }
            }

            $valid = Validator::make($data, [
                'full_name' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'max:50'],
                'location' => ['nullable', 'max:255'],
                'current_position' => ['nullable', 'max:255'],
                'current_company' => ['nullable', 'max:255'],
            ])->passes();

            if (! $valid || $this->isKnown($data['email'] ?? null)) {
                $skipped++;

                continue;
            }

            $created[] = $this->create($data + ['source' => 'Import'], $job);
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** @return array<int, array<string, mixed>> */
    public function rows(string $path, string $key = 'candidates'): array
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json') {
            $json = json_decode((string) file_get_contents($path), true);
            $rows = is_array($json) ? ($json[$key] ?? $json) : [];

            return array_values(array_filter(array_is_list($rows) ? $rows : [$rows], 'is_array'));
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '') ?: [];
        $rows = [];

        while (($line = fgetcsv($handle, escape: '')) !== false && count($rows) < self::IMPORT_LIMIT) {
            if (count($line) === count($header)) {
                $rows[] = array_combine($header, $line);
            }
        }

        fclose($handle);

        return $rows;
    }

    private function isKnown(?string $email): bool
    {
        return filled($email) && Candidate::query()->where('email', $email)->exists();
    }

    private function attachToJob(Candidate $candidate, ?Job $job): void
    {
        if ($job && auth()->user()?->hasPermission('matches.create')) {
            app(MatchService::class)->addToJob($candidate->id, $job);
        }
    }
}
