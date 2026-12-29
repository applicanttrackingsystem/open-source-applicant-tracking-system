<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Resumes and attachments were readable by anyone with the URL. Move them out of the public disk. */
return new class extends Migration
{
    public function up(): void
    {
        $this->move('public', 'local');
    }

    public function down(): void
    {
        $this->move('local', 'public');
    }

    private function move(string $from, string $to): void
    {
        foreach (DB::table('attachments')->pluck('storage_path') as $path) {
            if (! $path || ! Storage::disk($from)->exists($path)) {
                continue;
            }

            Storage::disk($to)->writeStream($path, Storage::disk($from)->readStream($path));
            Storage::disk($from)->delete($path);
        }
    }
};
