<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Contact;
use App\Models\DataImport;
use App\Models\Job;
use App\Models\JobPipeline;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Support\RecordEvents;
use App\Support\Terminology;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/** Administration > Data import: one file in, records out, and a line in the history. */
class DataImporter
{
    public const KINDS = ['candidates' => 'Candidates', 'jobs' => 'Jobs', 'clients' => 'Clients', 'contacts' => 'Contacts', 'resumes' => 'Resumes'];

    /** First row of the template for each kind; an asterisk in the help text marks what is needed. */
    public const COLUMNS = [
        'candidates' => ['full_name', 'email', 'phone', 'location', 'current_position', 'current_company', 'description'],
        'jobs' => ['position_name', 'client', 'location', 'headcount', 'description'],
        'clients' => ['name', 'website', 'location', 'address', 'description'],
        'contacts' => ['full_name', 'client', 'email', 'phone', 'location'],
    ];

    /** @param array<int, string> $paths files on the attachment disk
     * @param  array<string, string>  $names  original name by stored path */
    public function run(string $kind, array $paths, array $names = []): DataImport
    {
        $first = $paths[0] ?? '';
        $import = DataImport::query()->create([
            'kind' => $kind,
            'file_path' => $kind === 'resumes' ? null : $first,
            'file_name' => $kind === 'resumes' ? count($paths).' resumes' : ($names[$first] ?? basename($first)),
            'status' => 'running',
            'created_by' => auth()->id(),
        ]);

        try {
            [$created, $skipped, $problems] = RecordEvents::quietly(fn (): array => $this->import($kind, $paths, $names));
            $import->update([
                'status' => 'done',
                'row_count' => $created + $skipped,
                'created_count' => $created,
                'skipped_count' => $skipped,
                'error_log' => $problems === [] ? null : implode("\n", array_slice($problems, 0, 200)),
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $import->update(['status' => 'failed', 'error_log' => 'The file could not be read. Check that it matches the template.']);
        }

        return $import;
    }

    /** @return array<string, string> KINDS in the words of this account */
    public static function kinds(): array
    {
        return array_replace(self::KINDS, ['clients' => Terminology::organizations()]);
    }

    /** @return array{0: int, 1: int, 2: array<int, string>} */
    private function import(string $kind, array $paths, array $names): array
    {
        $intake = app(CandidateIntake::class);

        if ($kind === 'resumes') {
            $result = $intake->fromResumes($paths, $names);

            return [count($result['created']), $result['skipped'], []];
        }

        $path = Storage::disk(Attachment::DISK)->path($paths[0]);

        if ($kind === 'candidates') {
            $result = $intake->fromFile($path);

            return [count($result['created']), $result['skipped'], []];
        }

        $created = $skipped = 0;
        $problems = [];

        foreach (array_slice($intake->rows($path, $kind), 0, CandidateIntake::IMPORT_LIMIT) as $index => $row) {
            $data = $this->clean($row, self::COLUMNS[$kind]);
            $problem = match ($kind) {
                'clients' => $this->client($data),
                'jobs' => $this->job($data),
                'contacts' => $this->contact($data),
            };

            if ($problem === null) {
                $created++;
            } else {
                $skipped++;
                // Line 1 of the file is the header.
                $problems[] = 'Line '.($index + 2).': '.$problem;
            }
        }

        return [$created, $skipped, $problems];
    }

    /** @return array<string, string> */
    private function clean(array $row, array $columns): array
    {
        $data = [];

        foreach ($row as $key => $value) {
            $key = Str::snake(Str::lower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $key))));
            // Companies call the same column by their own word.
            $key = in_array($key, ['department', Str::snake(Str::lower(Terminology::organization()))], true) ? 'client' : $key;

            if (in_array($key, $columns, true) && is_scalar($value) && trim((string) $value) !== '') {
                $data[$key] = trim((string) $value);
            }
        }

        return $data;
    }

    private function invalid(array $data, array $rules): ?string
    {
        $validator = Validator::make($data, $rules);

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    private function client(array $data): ?string
    {
        if ($problem = $this->invalid($data, ['name' => 'required|max:255', 'website' => 'nullable|max:255', 'location' => 'nullable|max:255', 'address' => 'nullable|max:500'])) {
            return $problem;
        }

        if ($this->findClient($data['name'])) {
            return $data['name'].' already exists.';
        }

        $this->createClient($data);

        return null;
    }

    private function job(array $data): ?string
    {
        if ($problem = $this->invalid($data, ['position_name' => 'required|max:255', 'client' => 'required|max:255', 'location' => 'nullable|max:255', 'headcount' => 'nullable|integer|min:1|max:10000'])) {
            return $problem;
        }

        $pipeline = JobPipeline::query()->orderByDesc('is_default')->value('id');

        if (! $pipeline) {
            return 'No job pipeline exists yet.';
        }

        $client = $this->findClient($data['client']) ?? $this->createClient(['name' => $data['client']]);

        if (Job::query()->where('organization_id', $client->id)->where('position_name', $data['position_name'])->exists()) {
            return $data['position_name'].' already exists at '.$client->name.'.';
        }

        Job::query()->create([
            'position_name' => $data['position_name'],
            'organization_id' => $client->id,
            'pipeline_id' => $pipeline,
            'location' => $data['location'] ?? null,
            'headcount' => (int) ($data['headcount'] ?? 1),
            'description' => isset($data['description']) ? nl2br(e($data['description'])) : null,
            'status' => 'planning',
            'owner_id' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        return null;
    }

    private function contact(array $data): ?string
    {
        if ($problem = $this->invalid($data, ['full_name' => 'required|max:255', 'client' => 'required|max:255', 'email' => 'nullable|email|max:254', 'phone' => 'nullable|max:30', 'location' => 'nullable|max:255'])) {
            return $problem;
        }

        if (isset($data['email']) && Contact::query()->where('email', $data['email'])->exists()) {
            return $data['email'].' already exists.';
        }

        $client = $this->findClient($data['client']) ?? $this->createClient(['name' => $data['client']]);
        unset($data['client']);

        Contact::query()->create($data + [
            'display_name' => $data['full_name'],
            'organization_id' => $client->id,
            'owner_id' => auth()->id(),
            'created_by' => auth()->id(),
        ]);

        return null;
    }

    private function findClient(string $name): ?Organization
    {
        return Organization::query()->where('name', $name)->first();
    }

    private function createClient(array $data): Organization
    {
        return Organization::query()->create($data + [
            'stage_id' => OrganizationStage::query()->orderBy('position')->value('id'),
            'visibility' => auth()->user()->account->setting('organization_visibility.default') ?: 'public',
            'owner_id' => auth()->id(),
            'created_by' => auth()->id(),
        ]);
    }
}
