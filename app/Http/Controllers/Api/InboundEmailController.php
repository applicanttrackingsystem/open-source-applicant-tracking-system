<?php

namespace App\Http\Controllers\Api;

use App\Services\Mailbox\InboundEmailIngest;
use App\Support\InboxForwarding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Receives a forwarded candidate email from an inbound-email provider and hands
 * it to the ingest. Authenticated by a shared secret; the recipient address
 * names the workspace. Payload keys are normalised across Mailgun, Postmark,
 * SendGrid and the like, so any of them can post here.
 */
class InboundEmailController
{
    public function __invoke(Request $request, InboundEmailIngest $ingest): JsonResponse
    {
        $secret = (string) config('mail.inbound.secret');

        // Fail closed: no secret configured, or a wrong one, is never accepted.
        if (! InboxForwarding::enabled() || ! hash_equals($secret, (string) $request->header('X-Inbound-Secret'))) {
            return response()->json(['status' => 'unauthorized'], 403);
        }

        $recipients = $this->recipients($request);
        $account = InboxForwarding::accountForRecipients($recipients);

        if (! $account) {
            // 200 so the provider does not retry a message that is not for us.
            return response()->json(['status' => 'ignored']);
        }

        $message = $ingest->ingest($account, [
            'from' => $this->firstEmail($this->addresses($request->input('from') ?? $request->input('sender') ?? $request->input('From') ?? $request->input('FromFull'))),
            'from_name' => $this->name($request),
            'to' => $recipients,
            'cc' => $this->addresses($request->input('cc') ?? $request->input('Cc') ?? $request->input('CcFull')),
            'subject' => $request->input('subject') ?? $request->input('Subject'),
            'body' => $this->body($request),
            'message_id' => $request->input('message_id') ?? $request->input('Message-Id') ?? $request->input('MessageID'),
            'attachments' => $this->attachments($request),
        ]);

        return response()->json(['status' => $message ? 'ingested' : 'ignored']);
    }

    /** Every To/Cc address, for matching the forwarding token. @return array<int, string> */
    private function recipients(Request $request): array
    {
        $fields = [
            $request->input('to'), $request->input('To'), $request->input('ToFull'), $request->input('recipient'),
            $request->input('cc'), $request->input('Cc'), $request->input('CcFull'),
        ];

        $all = [];

        foreach ($fields as $field) {
            $all = array_merge($all, $this->addresses($field));
        }

        return array_values(array_unique(array_filter($all)));
    }

    /**
     * Flattens an address field to bare emails. Accepts a comma string, an array
     * of strings, or an array of {Email|address, Name} objects (Postmark style).
     *
     * @return array<int, string>
     */
    private function addresses(mixed $value): array
    {
        if (blank($value)) {
            return [];
        }

        if (is_string($value)) {
            return array_values(array_filter(array_map(fn ($part) => $this->email(trim($part)), explode(',', $value))));
        }

        $out = [];

        foreach ((array) $value as $item) {
            if (is_string($item)) {
                $out[] = $this->email($item);
            } elseif (is_array($item)) {
                $out[] = $this->email((string) ($item['Email'] ?? $item['email'] ?? $item['address'] ?? ''));
            }
        }

        return array_values(array_filter($out));
    }

    private function firstEmail(array $emails): ?string
    {
        return $emails[0] ?? null;
    }

    /** Pulls the address out of "Name <a@b.com>" or a bare address. */
    private function email(string $raw): ?string
    {
        $raw = trim($raw);

        if (preg_match('/<([^>]+)>/', $raw, $m)) {
            $raw = trim($m[1]);
        }

        return filter_var($raw, FILTER_VALIDATE_EMAIL) ? Str::lower($raw) : null;
    }

    private function name(Request $request): ?string
    {
        $from = $request->input('FromFull');

        if (is_array($from) && filled($from['Name'] ?? null)) {
            return (string) $from['Name'];
        }

        $raw = (string) ($request->input('from') ?? $request->input('From') ?? $request->input('sender') ?? '');

        if (preg_match('/^\s*"?([^"<]+?)"?\s*</', $raw, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function body(Request $request): ?string
    {
        return $request->input('html')
            ?? $request->input('body-html')
            ?? $request->input('HtmlBody')
            ?? $request->input('stripped-html')
            ?? $request->input('text')
            ?? $request->input('body-plain')
            ?? $request->input('TextBody')
            ?? $request->input('stripped-text');
    }

    /**
     * Normalises provider attachment shapes to {name, content} with raw bytes.
     * Postmark/SendGrid send base64 in the JSON; uploaded files come as real files.
     *
     * @return array<int, array{name: string, content: string}>
     */
    private function attachments(Request $request): array
    {
        $out = [];

        foreach ($request->allFiles() as $files) {
            foreach (is_array($files) ? $files : [$files] as $file) {
                $out[] = ['name' => $file->getClientOriginalName(), 'content' => (string) file_get_contents($file->getRealPath())];
            }
        }

        $json = $request->input('Attachments') ?? $request->input('attachments');

        if (is_array($json)) {
            foreach ($json as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $name = (string) ($item['Name'] ?? $item['name'] ?? $item['filename'] ?? '');
                $content = $item['Content'] ?? $item['content'] ?? null;

                if ($name !== '' && is_string($content)) {
                    $decoded = base64_decode($content, true);

                    if ($decoded !== false) {
                        $out[] = ['name' => $name, 'content' => $decoded];
                    }
                }
            }
        }

        return $out;
    }
}
