<?php

namespace App\Services\Mailbox;

use App\Services\WebhookSender;
use RuntimeException;

/** Just enough IMAP to read new mail: sign in, open the inbox, search, fetch. It never changes the mailbox. */
class ImapClient
{
    private int $tag = 0;

    /** @param resource $stream */
    public function __construct(private $stream)
    {
        stream_set_timeout($this->stream, 20);
    }

    public static function connect(string $host): self
    {
        // People type this address, so it may not point inside our own network.
        $address = WebhookSender::publicAddress('https://'.$host);

        if ($address === null || parse_url('https://'.$host, PHP_URL_HOST) !== $host) {
            throw new RuntimeException('That mail server address cannot be used.');
        }

        $context = stream_context_create(['ssl' => ['peer_name' => $host, 'verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $stream = @stream_socket_client("tls://{$address}:993", $code, $message, 10, STREAM_CLIENT_CONNECT, $context);

        if ($stream === false) {
            throw new RuntimeException("Could not connect to {$host}.");
        }

        return new self($stream);
    }

    public function login(string $user, string $password): void
    {
        $this->greeting();
        $this->command('LOGIN '.self::quote($user).' '.self::quote($password), 'The mail server refused the email address or password.');
    }

    /** @return int the number that changes when the server renumbers its messages */
    public function openInbox(): int
    {
        foreach ($this->command('EXAMINE INBOX') as [$line]) {
            if (preg_match('/UIDVALIDITY (\d+)/i', $line, $found)) {
                return (int) $found[1];
            }
        }

        return 0;
    }

    /** @return array<int, int> */
    public function search(string $criteria): array
    {
        $ids = [];

        foreach ($this->command('UID SEARCH '.$criteria) as [$line]) {
            if (preg_match('/^\* SEARCH([\d ]*)/i', $line, $found)) {
                $ids = [...$ids, ...array_map('intval', preg_split('/ +/', trim($found[1]), -1, PREG_SPLIT_NO_EMPTY))];
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @param  array<int, int>  $uids
     * @return array<int, array{header: string, size: int}>
     */
    public function senders(array $uids): array
    {
        $found = [];

        foreach ($uids === [] ? [] : $this->command('UID FETCH '.implode(',', $uids).' (UID RFC822.SIZE BODY.PEEK[HEADER.FIELDS (FROM)])') as [$line, $literals]) {
            if (preg_match('/\bUID (\d+)/i', $line, $uid)) {
                preg_match('/RFC822\.SIZE (\d+)/i', $line, $size);
                $found[(int) $uid[1]] = ['header' => $literals[0] ?? '', 'size' => (int) ($size[1] ?? 0)];
            }
        }

        return $found;
    }

    public function message(int $uid): string
    {
        foreach ($this->command("UID FETCH {$uid} (BODY.PEEK[])") as [, $literals]) {
            if ($literals !== []) {
                return $literals[0];
            }
        }

        return '';
    }

    public function close(): void
    {
        if (is_resource($this->stream)) {
            @fwrite($this->stream, "Z LOGOUT\r\n");
            fclose($this->stream);
        }
    }

    private function greeting(): void
    {
        if (! str_starts_with($this->line(), '* OK')) {
            throw new RuntimeException('The mail server did not answer as expected.');
        }
    }

    /** @return array<int, array{string, array<int, string>}> each answer line with the blocks of text inside it */
    private function command(string $command, string $failure = 'The mail server refused a request.'): array
    {
        $tag = 'A'.(++$this->tag);
        fwrite($this->stream, "{$tag} {$command}\r\n");
        $answers = [];

        while (true) {
            $line = $this->line();
            $literals = [];

            // "{123}" at the end of a line means 123 bytes of text follow.
            while (preg_match('/\{(\d+)\}$/', $line, $size)) {
                $literals[] = $this->bytes((int) $size[1]);
                $line .= $this->line();
            }

            if (str_starts_with($line, $tag.' ')) {
                if (! str_starts_with($line, $tag.' OK')) {
                    throw new RuntimeException($failure);
                }

                return $answers;
            }

            $answers[] = [$line, $literals];
        }
    }

    private function line(): string
    {
        $line = fgets($this->stream);

        if ($line === false) {
            throw new RuntimeException('The mail server stopped answering.');
        }

        return rtrim($line, "\r\n");
    }

    private function bytes(int $length): string
    {
        $text = '';

        while (strlen($text) < $length) {
            $part = fread($this->stream, min(8192, $length - strlen($text)));

            if ($part === false || $part === '') {
                throw new RuntimeException('The mail server stopped answering.');
            }

            $text .= $part;
        }

        return $text;
    }

    private static function quote(string $value): string
    {
        // A line break would let someone slip in a second command.
        if (preg_match('/[\r\n\0]/', $value)) {
            throw new RuntimeException('The email address or password contains characters that are not allowed.');
        }

        return '"'.addcslashes($value, '"\\').'"';
    }
}
