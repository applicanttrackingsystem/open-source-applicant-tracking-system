<?php

namespace App\Models;

use App\Models\Concerns\LogsToEntityHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    use LogsToEntityHistory;

    public $timestamps = false;

    protected function historyLabel(): string
    {
        return ($this->kind === 'resume' ? 'resume ' : 'file ').$this->file_name;
    }

    protected $guarded = ['id'];

    /** Resumes and files hold personal data, so they live off the web root. */
    public const DISK = 'local';

    /** Pictures people may upload. SVG is left out because it can carry scripts. */
    public const PICTURES = ['image/jpeg', 'image/png', 'image/webp'];

    protected static function booted(): void
    {
        static::creating(function (Attachment $attachment): void {
            $disk = Storage::disk(self::DISK);

            if ($attachment->storage_path && $disk->exists($attachment->storage_path)) {
                $attachment->mime_type ??= $disk->mimeType($attachment->storage_path) ?: null;
                $attachment->size_bytes ??= $disk->size($attachment->storage_path);
            }
        });

        static::deleted(fn (Attachment $attachment) => $attachment->storage_path
            ? Storage::disk(self::DISK)->delete($attachment->storage_path)
            : null);
    }

    /** A signed link that stops working after half an hour. */
    public function url(): string
    {
        return Storage::disk(self::DISK)->temporaryUrl($this->storage_path, now()->addMinutes(30));
    }

    public function isSound(): bool
    {
        return in_array(strtolower(pathinfo((string) $this->storage_path, PATHINFO_EXTENSION)), ['webm', 'ogg', 'm4a', 'mp3', 'wav'], true);
    }

    protected function casts(): array
    {
        return [
            'is_visible_to_guests' => 'boolean',
            'uploaded_at' => 'datetime',
        ];
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
