<?php

namespace App\Services;

use App\Models\Candidate;
use Illuminate\Support\Str;

/** Understands the address of a public profile. The page itself is never read: LinkedIn and others forbid that. */
class ProfileLinks
{
    private const PATTERNS = [
        'linkedin' => ['~^(?:[a-z]{2,3}\.)?linkedin\.com/in/([^/?#]+)~i', 'https://www.linkedin.com/in/%s', 'LinkedIn'],
        'github' => ['~^(?:www\.)?github\.com/([a-z\d][a-z\d-]{0,38})/?(?:[?#].*)?$~i', 'https://github.com/%s', 'GitHub'],
        'behance' => ['~^(?:www\.)?behance\.net/([\w-]+)/?(?:[?#].*)?$~i', 'https://www.behance.net/%s', 'Behance'],
        'dribbble' => ['~^(?:www\.)?dribbble\.com/([\w-]+)/?(?:[?#].*)?$~i', 'https://dribbble.com/%s', 'Dribbble'],
    ];

    /** @return array{network: string, url: string, source: string, name: string}|null */
    public static function read(?string $address): ?array
    {
        $address = preg_replace('~^https?://~i', '', trim((string) $address));

        foreach (self::PATTERNS as $network => [$pattern, $url, $source]) {
            if (preg_match($pattern, $address, $found)) {
                $handle = rawurldecode($found[1]);

                if (! mb_check_encoding($handle, 'UTF-8') || ! preg_match('/^[\p{L}\p{M}\p{N}_-]+$/u', $handle)) {
                    return null;
                }

                // Addresses often end in a code that is not part of the name, as in jane-doe-1a2b3c.
                $words = array_filter(preg_split('/[-_]+/', $handle), fn (string $word): bool => $word !== '' && ! preg_match('/\d/', $word));

                return ['network' => $network, 'url' => sprintf($url, rawurlencode(mb_strtolower($handle))), 'source' => $source, 'name' => Str::title(implode(' ', $words))];
            }
        }

        return null;
    }

    public static function known(string $url): ?Candidate
    {
        return Candidate::query()->whereHas('socialProfiles', fn ($query) => $query->whereIn('url', [$url, $url.'/']))->first();
    }
}
