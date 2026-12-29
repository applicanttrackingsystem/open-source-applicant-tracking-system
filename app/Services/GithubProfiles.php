<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Candidate;
use App\Models\CandidateSocialProfile;
use App\Models\Skill;
use App\Support\OutsideServices;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Public developer profiles. GitHub does not allow its data to be used for
 * unasked mail, so email addresses are left out on purpose.
 */
class GithubProfiles
{
    public const PER_PAGE = 10;

    public static function login(?string $url): ?string
    {
        return preg_match('~^https?://(?:www\.)?github\.com/([a-z\d](?:[a-z\d-]{0,38}))/?(?:[?#].*)?$~i', (string) $url, $found) ? $found[1] : null;
    }

    /** @return array{total: int, people: array<int, array<string, mixed>>} */
    public function search(?Account $account, string $words, ?string $language, ?string $location, int $page = 1): array
    {
        $term = fn (string $value): string => '"'.trim(str_replace(['"', ':'], ' ', $value)).'"';
        $query = implode(' ', array_filter([
            trim(str_replace(['"', ':'], ' ', $words)),
            filled($language) ? 'language:'.$term($language) : null,
            filled($location) ? 'location:'.$term($location) : null,
            'type:user',
        ]));
        $found = $this->get($account, '/search/users', ['q' => $query, 'per_page' => self::PER_PAGE, 'page' => $page]);

        return [
            'total' => (int) ($found['total_count'] ?? 0),
            'people' => collect($found['items'] ?? [])->map(function (array $person) use ($account): array {
                try {
                    $details = $this->person($account, $person['login']);
                } catch (Throwable) {
                    // Over the hourly limit: the name on GitHub is still useful.
                    $details = [];
                }

                return $details + ['login' => $person['login'], 'url' => 'https://github.com/'.$person['login'], 'name' => $person['login'], 'location' => null, 'company' => null, 'bio' => null, 'repositories' => null, 'followers' => null];
            })->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function person(?Account $account, string $login): array
    {
        return Cache::remember('github-person-'.strtolower($login), now()->addDay(), function () use ($account, $login): array {
            $person = $this->get($account, '/users/'.rawurlencode($login));

            return [
                'login' => $person['login'],
                'url' => 'https://github.com/'.$person['login'],
                'name' => $person['name'] ?: $person['login'],
                'location' => $person['location'] ?? null,
                'company' => isset($person['company']) ? ltrim($person['company'], '@') : null,
                'bio' => $person['bio'] ?? null,
                'website' => $person['blog'] ?? null,
                'repositories' => $person['public_repos'] ?? 0,
                'followers' => $person['followers'] ?? 0,
                'since' => substr($person['created_at'] ?? '', 0, 4),
            ];
        });
    }

    /** Languages of their own projects, most used first. @return array<string, int> */
    public function languages(?Account $account, string $login): array
    {
        return collect($this->get($account, '/users/'.rawurlencode($login).'/repos', ['per_page' => 100, 'sort' => 'pushed', 'type' => 'owner']))
            ->reject(fn (array $project): bool => (bool) ($project['fork'] ?? false))
            ->pluck('language')->filter()->countBy()->sortDesc()->all();
    }

    /** Fills only what is empty. @return array<int, string> what was added */
    public function enrich(CandidateSocialProfile $profile): array
    {
        $login = self::login($profile->url) ?? throw new RuntimeException('That is not the address of a GitHub profile.');
        $candidate = $profile->candidate;
        $person = $this->person($candidate->account, $login);
        $person['languages'] = $this->languages($candidate->account, $login);
        $profile->update(['enriched_json' => $person + ['fetched_at' => now()->toDateString()]]);
        $added = [];

        foreach (['location' => 'location', 'current_company' => 'company', 'description' => 'bio'] as $field => $source) {
            if (blank($candidate->{$field}) && filled($person[$source])) {
                $candidate->{$field} = mb_substr($person[$source], 0, 255);
                $added[] = str_replace('_', ' ', $field);
            }
        }

        $candidate->save();
        $skills = Skill::query()->whereIn('name', array_keys($person['languages']))->pluck('name', 'id');
        $new = $candidate->skills()->syncWithoutDetaching($skills->keys()->all())['attached'];

        return [...$added, ...$skills->only($new)->values()->all()];
    }

    public function known(string $url): ?Candidate
    {
        return Candidate::query()->whereHas('socialProfiles', fn ($query) => $query->where('url', $url))->first();
    }

    public function add(string $login): Candidate
    {
        $account = auth()->user()->account;
        $person = $this->person($account, $login);

        if ($known = $this->known($person['url'])) {
            return $known;
        }

        $candidate = app(CandidateIntake::class)->create(['full_name' => mb_substr($person['name'], 0, 255), 'source' => 'GitHub', 'gdpr_consent' => 'pending']);
        $this->enrich($candidate->socialProfiles()->create(['network' => 'github', 'url' => $person['url']]));

        return $candidate;
    }

    /** @param array<string, mixed> $query @return array<mixed> */
    private function get(?Account $account, string $path, array $query = []): array
    {
        $token = OutsideServices::get($account, 'github_token');
        $answer = Http::baseUrl('https://api.github.com')->timeout(10)->withUserAgent('open-ats')
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->when($token, fn (PendingRequest $request) => $request->withToken($token))
            ->get($path, $query);

        if ($answer->failed()) {
            throw new RuntimeException(match ($answer->status()) {
                403, 429 => 'GitHub\'s free limit is used up. Try again in an hour, or add a GitHub token under Administration > Outside services.',
                401 => 'GitHub refused the saved token.',
                404 => 'That GitHub profile does not exist.',
                default => 'GitHub answered '.$answer->status().'.',
            });
        }

        return $answer->json() ?? [];
    }
}
