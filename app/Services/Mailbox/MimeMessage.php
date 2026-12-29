<?php

namespace App\Services\Mailbox;

use Illuminate\Support\Carbon;
use Throwable;

/** Turns the raw text of an email into the parts we keep. */
class MimeMessage
{
    public ?string $html = null;

    public ?string $text = null;

    /** @var array<int, array{name: string, content: string}> */
    public array $files = [];

    /** @var array<string, string> */
    private array $headers;

    public function __construct(string $raw)
    {
        [$this->headers, $body] = self::split($raw);
        $this->read($this->headers, $body, 0);
    }

    public function subject(): string
    {
        return mb_substr(self::decode($this->headers['subject'] ?? ''), 0, 500);
    }

    public function id(): string
    {
        return mb_substr(trim($this->headers['message-id'] ?? '', '<> '), 0, 255);
    }

    public function date(): Carbon
    {
        try {
            $date = Carbon::parse(preg_replace('/\(.*\)/', '', $this->headers['date'] ?? 'now'))->setTimezone(config('app.timezone'));

            return $date->isFuture() ? now() : $date;
        } catch (Throwable) {
            return now();
        }
    }

    /** @return array<int, string> */
    public function addresses(string $header): array
    {
        return self::emails($this->headers[$header] ?? '');
    }

    public function body(): string
    {
        return $this->html ?? nl2br(e((string) $this->text));
    }

    /** @return array<int, string> */
    public static function emails(string $value): array
    {
        // Names come before the address and may themselves look like one.
        $value = preg_replace('/"(?:[^"\\\\]|\\\\.)*"/', '', $value);
        preg_match_all('/<\s*([^<>\s]+@[^<>\s]+)\s*>/', $value, $inBrackets);
        $found = $inBrackets[1];

        foreach (explode(',', preg_replace('/[^,]*<[^>]*>/', '', $value)) as $bare) {
            $found[] = trim($bare);
        }

        return array_values(array_unique(array_filter(array_map('mb_strtolower', $found), fn (string $email): bool => (bool) filter_var($email, FILTER_VALIDATE_EMAIL))));
    }

    /** @return array{array<string, string>, string} */
    public static function split(string $raw): array
    {
        [$head, $body] = array_pad(preg_split('/\r?\n\r?\n/', $raw, 2), 2, '');
        $headers = [];

        foreach (preg_split('/\r?\n/', preg_replace('/\r?\n[ \t]+/', ' ', $head)) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] ??= trim($value);
            }
        }

        return [$headers, $body];
    }

    /** @param array<string, string> $headers */
    private function read(array $headers, string $body, int $depth): void
    {
        $type = strtolower(trim(explode(';', $headers['content-type'] ?? 'text/plain')[0]));

        if (str_starts_with($type, 'multipart/') && $depth < 8) {
            $boundary = self::parameter($headers['content-type'], 'boundary');

            if (blank($boundary)) {
                return;
            }

            $parts = preg_split('/(?:^|\r?\n)--'.preg_quote($boundary, '/').'(?:--)?[ \t]*(?:\r?\n|$)/', $body);

            foreach (array_slice($parts, 1, 50) as $part) {
                if (trim($part) !== '') {
                    $this->read(...[...self::split($part), $depth + 1]);
                }
            }

            return;
        }

        $content = match (strtolower($headers['content-transfer-encoding'] ?? '')) {
            'base64' => (string) base64_decode(preg_replace('/\s+/', '', $body)),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
        $name = self::parameter($headers['content-disposition'] ?? '', 'filename') ?? self::parameter($headers['content-type'] ?? '', 'name');

        if ($name !== null || str_starts_with(strtolower($headers['content-disposition'] ?? ''), 'attachment')) {
            $this->files[] = ['name' => basename(str_replace('\\', '/', self::decode($name ?? 'file'))), 'content' => $content];
        } elseif ($type === 'text/html') {
            $this->html ??= self::utf8($content, self::parameter($headers['content-type'], 'charset'));
        } elseif ($type === 'text/plain') {
            $this->text ??= self::utf8($content, self::parameter($headers['content-type'] ?? '', 'charset'));
        }
    }

    private static function parameter(string $header, string $name): ?string
    {
        if (preg_match('/;\s*'.$name.'\*=(?:[\w-]*\'[^\']*\')?([^;]+)/i', $header, $found)) {
            return rawurldecode(trim($found[1], ' "'));
        }

        return preg_match('/;\s*'.$name.'=(?:"([^"]*)"|([^;\s]+))/i', $header, $found) ? ($found[1] !== '' ? $found[1] : ($found[2] ?? null)) : null;
    }

    private static function utf8(string $text, ?string $charset): string
    {
        $converted = $charset ? @iconv($charset, 'UTF-8//IGNORE', $text) : $text;

        return mb_scrub($converted === false ? $text : $converted, 'UTF-8');
    }

    private static function decode(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return mb_scrub($decoded === false ? $value : $decoded, 'UTF-8');
    }
}
