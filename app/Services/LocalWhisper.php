<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

/**
 * The Whisper program installed next to this app. Its place comes only from the
 * server's own settings (WHISPER_PATH), never from the browser: whoever could
 * type it there could run any program.
 */
class LocalWhisper
{
    private const PLACES = ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin'];

    public static function program(): ?string
    {
        $path = config('services.whisper.path') ?: (new ExecutableFinder)->find('whisper', null, self::PLACES);

        return $path && is_file($path) && is_executable($path) ? $path : null;
    }

    /** Models already on this computer. Others would be downloaded, which must be somebody's choice. @return array<string, string> */
    public static function models(): array
    {
        $names = array_map(fn (string $file): string => basename($file, '.pt'), glob(self::folder().'/*.pt') ?: []);
        $order = array_flip(['large-v3', 'large-v2', 'turbo', 'large-v3-turbo', 'medium', 'small', 'base', 'tiny']);
        usort($names, fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return array_combine($names, $names);
    }

    public static function ready(): bool
    {
        return self::program() !== null && self::models() !== [];
    }

    private static function folder(): string
    {
        if ($folder = config('services.whisper.models')) {
            return rtrim($folder, '/');
        }

        // Web servers and the processes they start often have no HOME.
        $home = getenv('HOME') ?: (function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['dir'] ?? '' : '');

        return $home.'/.cache/whisper';
    }

    public function text(string $sound, string $name, ?string $model): string
    {
        $models = self::models();

        if (! self::ready()) {
            throw new RuntimeException('Whisper was not found on this computer.');
        }

        $model = isset($models[$model]) ? $model : array_key_first($models);
        $disk = Storage::disk('local');
        $folder = 'whisper/'.Str::random(20);
        $extension = preg_replace('/[^a-z0-9]/', '', strtolower(pathinfo($name, PATHINFO_EXTENSION))) ?: 'webm';
        $disk->put("{$folder}/sound.{$extension}", $sound);
        set_time_limit(0);

        try {
            $result = Process::timeout(900)
                // Whisper calls ffmpeg, which a web server's short PATH often leaves out.
                ->env(['PATH' => implode(':', array_filter([getenv('PATH'), ...self::PLACES, '/bin'])), 'PYTHONIOENCODING' => 'utf-8'])
                ->run([
                    self::program(), $disk->path("{$folder}/sound.{$extension}"),
                    '--model', $model, '--model_dir', self::folder(),
                    '--output_format', 'json', '--output_dir', $disk->path($folder), '--fp16', 'False', '--verbose', 'False',
                ]);
            $text = json_decode((string) $disk->get("{$folder}/sound.json"), true)['text'] ?? null;

            if (! is_string($text)) {
                throw new RuntimeException('Whisper made no text. '.Str::limit(Str::afterLast(trim($result->errorOutput()), "\n"), 150));
            }

            return trim($text);
        } finally {
            $disk->deleteDirectory($folder);
        }
    }
}
