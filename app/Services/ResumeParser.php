<?php

namespace App\Services;

use App\Models\Skill;
use Illuminate\Support\Str;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Reads candidate details out of a resume with plain text rules. Nothing leaves
 * the server. A scanned PDF holds pictures, not text, so only its file name is
 * used.
 */
class ResumeParser
{
    public function text(string $path): string
    {
        if (! is_file($path)) {
            return '';
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'pdf' => $this->pdfText($path),
            'docx' => (string) app(DocumentPreview::class)->docxText($path),
            'rtf' => trim((string) preg_replace('/\{\\\\\*[^}]*\}|\\\\[a-z]+-?\d* ?|[{}]/i', '', (string) file_get_contents($path))),
            default => '',
        };
    }

    /** @return array{full_name: string, email: ?string, phone: ?string, skill_ids: array<int, int>} */
    public function parse(string $text, string $fileName): array
    {
        preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $email);
        preg_match('/(?<![\d\w])\+?\d[\d \-().]{8,}\d(?!\w)/', $text, $phone);

        return [
            'full_name' => $this->name($text) ?? $this->nameFromFile($fileName),
            'email' => isset($email[0]) ? Str::lower($email[0]) : null,
            'phone' => isset($phone[0]) && strlen((string) preg_replace('/\D/', '', $phone[0])) <= 15 ? trim($phone[0]) : null,
            'skill_ids' => Skill::query()->get(['id', 'name'])
                ->filter(fn (Skill $skill) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($skill->name, '/').'(?![\p{L}\p{N}])/iu', $text))
                ->pluck('id')
                ->values()
                ->all(),
        ];
    }

    private function pdfText(string $path): string
    {
        try {
            $config = new Config;
            // Skip pictures, which cost memory and hold no text.
            $config->setRetainImageContent(false);

            return trim((new Parser([], $config))->parseFile($path)->getText());
        } catch (Throwable) {
            // Encrypted or damaged files still create a candidate from the file name.
            return '';
        }
    }

    /** A name is the first short line made of two to five words and no digits. */
    private function name(string $text): ?string
    {
        foreach (array_slice(array_filter(array_map('trim', preg_split('/\R/', $text) ?: [])), 0, 5) as $line) {
            $line = trim((string) preg_split('/\s{3,}|\|/', $line)[0]);

            if (mb_strlen($line) <= 60
                && preg_match('/^\p{L}[\p{L}.\'\-]*( \p{L}[\p{L}.\'\-]*){1,4}$/u', $line)
                && ! preg_match('/\b(resume|curriculum|vitae|profile|summary|objective)\b/i', $line)) {
                return Str::title(Str::lower($line));
            }
        }

        return null;
    }

    private function nameFromFile(string $fileName): string
    {
        $name = preg_replace('/\b(resume|cv|final|updated|new|copy)\b|\d+/i', ' ', str_replace(['_', '-', '.'], ' ', pathinfo($fileName, PATHINFO_FILENAME)));

        return Str::title(trim((string) preg_replace('/\s+/', ' ', (string) $name))) ?: 'Unnamed candidate';
    }
}
