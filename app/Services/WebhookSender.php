<?php

namespace App\Services;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Tells another system that something happened here. */
class WebhookSender
{
    public const EVENTS = [
        'candidate.created' => 'Candidate created',
        'job.created' => 'Job created',
        'job.status_changed' => 'Job status changed',
        'match.created' => 'Candidate added to a job',
        'match.stage_changed' => 'Candidate changed stage',
        'match.dropped' => 'Candidate dropped',
    ];

    /** @param array<string, mixed> $data */
    public function send(Webhook $webhook, string $event, array $data): bool
    {
        $body = json_encode(['id' => (string) Str::uuid(), 'event' => $event, 'sent_at' => now()->toIso8601String(), 'data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $status = null;
        $error = null;

        try {
            $host = (string) parse_url($webhook->url, PHP_URL_HOST);
            $port = parse_url($webhook->url, PHP_URL_PORT) ?: 443;
            $address = self::publicAddress($webhook->url);

            if ($address === null) {
                $error = 'Address refused: it must be https and reachable on the public internet.';
            } else {
                $response = Http::timeout(5)->connectTimeout(3)
                    ->withoutRedirecting()
                    // Connect to the address that was checked, not to a second lookup.
                    ->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$address}"]]])
                    ->withHeaders(['X-OpenATS-Event' => $event, 'X-OpenATS-Signature' => 'sha256='.hash_hmac('sha256', $body, $webhook->secret)])
                    ->withBody($body, 'application/json')
                    ->post($webhook->url);
                $status = $response->status();
                $error = $response->successful() ? null : 'The other side answered '.$status.'.';
            }
        } catch (Throwable $exception) {
            $error = Str::limit($exception->getMessage(), 480);
        }

        $webhook->forceFill(['last_status' => $status, 'last_error' => $error, 'last_sent_at' => now()])->saveQuietly();

        return $error === null;
    }

    /** The IP to call, or null when the address is not https or points inside our own network. */
    public static function publicAddress(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host)) {
            return null;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $addresses[0] ?? null;
    }
}
