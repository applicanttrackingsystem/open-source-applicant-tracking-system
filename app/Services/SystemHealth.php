<?php

namespace App\Services;

use App\Models\Attachment;
use App\Support\AiSettings;
use App\Support\MailSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Quick answers to "is everything set up?". Nothing here calls an outside service. */
class SystemHealth
{
    /** @return array<string, array{ok: bool, text: string}> */
    public static function checks(): array
    {
        $check = function (callable $work): array {
            try {
                return $work();
            } catch (Throwable $exception) {
                report($exception);

                return ['ok' => false, 'text' => 'Check failed. See the application log.'];
            }
        };

        return [
            'Database' => $check(function (): array {
                DB::select('select 1');
                $files = glob(database_path('migrations/*.php')) ?: [];
                $waiting = count($files) - DB::table('migrations')->whereIn('migration', array_map(fn ($file) => basename($file, '.php'), $files))->count();

                return ['ok' => $waiting === 0, 'text' => $waiting === 0 ? 'Connected and up to date' : "{$waiting} updates waiting: run php artisan migrate"];
            }),
            'File storage' => $check(function (): array {
                $disk = Storage::disk(Attachment::DISK);
                $disk->put('health-check.txt', 'ok');
                $ok = $disk->get('health-check.txt') === 'ok';
                $disk->delete('health-check.txt');

                return ['ok' => $ok, 'text' => $ok ? 'Files can be saved' : 'Files cannot be saved'];
            }),
            'Email' => $check(fn (): array => MailSettings::canSend() ? ['ok' => true, 'text' => 'Mail server is set'] : ['ok' => false, 'text' => 'No mail server: no email is sent']),
            'AI' => $check(fn (): array => AiSettings::resolve(auth()->user()->account) ? ['ok' => true, 'text' => 'Set up'] : ['ok' => false, 'text' => 'Not set up: Copilot only counts and searches']),
            'Failed background jobs' => $check(function (): array {
                $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

                return ['ok' => $failed === 0, 'text' => (string) $failed];
            }),
            'Upload limit' => $check(function (): array {
                $size = ini_parse_quantity((string) ini_get('upload_max_filesize'));

                return ['ok' => $size >= 20 * 1024 * 1024, 'text' => ini_get('upload_max_filesize').($size < 20 * 1024 * 1024 ? ': raise upload_max_filesize to 20M' : '')];
            }),
            'Debug mode' => ['ok' => ! (config('app.debug') && app()->isProduction()), 'text' => config('app.debug') ? 'On: switch off before going public' : 'Off'],
        ];
    }
}
