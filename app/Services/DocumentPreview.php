<?php

namespace App\Services;

use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Decides how an uploaded file can be previewed in the browser:
 * PDF and images natively, DOCX as extracted text, anything else as a download.
 * Files are never handed to an outside viewer: they are people's resumes.
 */
class DocumentPreview
{
    /**
     * @return array{mode: string, url: string, name: string, text: ?string}
     */
    public function describe(Attachment $attachment): array
    {
        $path = (string) $attachment->storage_path;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $url = $path !== '' ? $attachment->url() : '';
        $exists = Storage::disk(Attachment::DISK)->exists($path);

        $mode = match (true) {
            ! $exists => 'missing',
            $extension === 'pdf' => 'pdf',
            in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) => 'image',
            $extension === 'docx' => 'docx',
            in_array($extension, ['webm', 'ogg', 'm4a', 'mp3', 'wav'], true) => 'audio',
            default => 'download',
        };

        return [
            'mode' => $mode,
            'url' => $url,
            'name' => $attachment->file_name ?: basename($path),
            'text' => $mode === 'docx' ? $this->docxText(Storage::disk(Attachment::DISK)->path($path)) : null,
        ];
    }

    public function docxText(string $absolutePath): ?string
    {
        $zip = new ZipArchive;

        if ($zip->open($absolutePath) !== true) {
            return null;
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return null;
        }

        $xml = preg_replace('#</w:p>#', "\n", $xml);
        $xml = preg_replace('#<w:(?:tab|br)\s*/>#', ' ', $xml);
        $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text)) ?: null;
    }
}
