<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Note;
use App\Support\OutsideServices;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

use function Illuminate\Support\php_binary;

/** Turns recordings into text through any service that speaks OpenAI's audio format, also one on our own server. */
class Transcriber
{
    public const MAX_TRIES = 3;

    /** name, address, model */
    public const PROVIDERS = [
        'local' => ['Whisper on this computer (free, private)', null, null],
        'openai' => ['OpenAI, with your own key', 'https://api.openai.com/v1', 'whisper-1'],
        'groq' => ['Groq, with your own key', 'https://api.groq.com/openai/v1', 'whisper-large-v3-turbo'],
        'own' => ['Another Whisper server', null, 'whisper-1'],
    ];

    /** Who receives the recording, in words a candidate understands. */
    public static function service(?Account $account): string
    {
        return match (OutsideServices::get($account, 'transcribe_provider')) {
            'local', 'own' => 'our own server',
            'openai' => 'OpenAI',
            'groq' => 'Groq',
            default => 'an outside service',
        };
    }

    /** The recording may go only to the service that was named to the candidate. */
    private static function agreed(Interview $interview): bool
    {
        return OutsideServices::transcribeReady($interview->account) && $interview->transcribe === self::service($interview->account);
    }

    public function text(?Account $account, string $sound, string $name): string
    {
        if (! OutsideServices::transcribeReady($account)) {
            throw new RuntimeException('Set up transcription under Administration > Outside services first.');
        }

        if (OutsideServices::get($account, 'transcribe_provider') === 'local') {
            return app(LocalWhisper::class)->text($sound, $name, OutsideServices::get($account, 'transcribe_whisper'));
        }

        [, $address, $model] = self::PROVIDERS[OutsideServices::get($account, 'transcribe_provider')];
        $key = OutsideServices::get($account, 'transcribe_key');

        $answer = Http::baseUrl($address ?? rtrim((string) OutsideServices::get($account, 'transcribe_url'), '/'))
            ->timeout(120)->connectTimeout(5)->withoutRedirecting()->acceptJson()
            ->when($key, fn (PendingRequest $request) => $request->withToken($key))
            ->attach('file', $sound, $name)
            ->post('/audio/transcriptions', ['model' => OutsideServices::get($account, 'transcribe_model') ?? $model, 'response_format' => 'json']);

        if (! $answer->successful() || ! is_string($answer->json('text'))) {
            throw new RuntimeException(match ($answer->status()) {
                401, 403 => 'The transcription service refused the key.',
                429 => 'The transcription service is over its limit. Try again later.',
                default => 'The transcription service gave no text (answer '.$answer->status().').',
            });
        }

        return trim($answer->json('text'));
    }

    /** Starts after the candidate's page has answered. Whisper on this computer can take minutes, so it gets its own process. */
    public function later(Interview $interview): void
    {
        if (OutsideServices::get($interview->account, 'transcribe_provider') !== 'local') {
            dispatch(fn () => app(self::class)->interview($interview))->afterResponse();

            return;
        }

        $command = implode(' ', array_map(escapeshellarg(...), [php_binary(), base_path('artisan'), 'interviews:transcribe', (string) $interview->id]));
        Process::path(base_path())->run(['/bin/sh', '-c', "nohup {$command} > /dev/null 2>&1 &"]);
    }

    public function attachment(Attachment $file, ?Account $account): string
    {
        if ($file->transcript === null) {
            $sound = Storage::disk(Attachment::DISK)->get($file->storage_path) ?? throw new RuntimeException('The recording is missing.');
            $file->forceFill(['transcript' => $this->text($account, $sound, $file->file_name)])->saveQuietly();
        }

        return $file->transcript;
    }

    /** Writes all answers down in one note. Safe to call again: finished answers are not sent twice. */
    public function interview(Interview $interview): bool
    {
        $lock = Cache::lock('transcribe-'.$interview->id, 1800);

        if (! $lock->get()) {
            return false;
        }

        try {
            $interview = Interview::query()->withoutGlobalScope('account')->find($interview->id);

            if (! $interview?->transcribe || $interview->transcribed_at || $interview->transcribe_tries >= self::MAX_TRIES || ! self::agreed($interview)) {
                return false;
            }

            $interview->forceFill(['transcribe_tries' => $interview->transcribe_tries + 1])->saveQuietly();
            $files = Attachment::query()->where('interview_id', $interview->id)->orderBy('id')->get()->keyBy('file_name');
            $lines = [];

            foreach ($interview->questions as $index => $question) {
                $file = $files->get($interview->answers[$index] ?? '');
                $lines[] = $question."\n".($file ? ($this->attachment($file, $interview->account) ?: '(nothing was heard)') : '(recording was deleted)');
            }

            $match = JobMatch::query()->withoutGlobalScopes(['account', JobMatch::CLIENT_SCOPE])->findOrFail($interview->match_id);
            $job = Job::query()->withoutGlobalScopes(['account', Job::CLIENT_SCOPE])->find($match->job_id);
            Note::query()->create([
                'account_id' => $interview->account_id,
                'entity_type' => (new Candidate)->getMorphClass(),
                'entity_id' => $match->candidate_id,
                'body' => "Transcript of voice interview for {$job?->position_name}\nWritten by a computer and may be wrong. Listen to the recording before you decide anything.\n\n".implode("\n\n", $lines),
                'visibility' => 'private',
                'created_by' => $interview->created_by,
            ]);
            $interview->forceFill(['transcribed_at' => now()])->saveQuietly();

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        } finally {
            $lock->release();
        }
    }
}
