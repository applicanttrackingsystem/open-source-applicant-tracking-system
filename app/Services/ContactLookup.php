<?php

namespace App\Services;

use App\Models\Account;
use App\Support\OutsideServices;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Asks Hunter for a work email. The name and company go to them; nothing else does. */
class ContactLookup
{
    /** @return array{email: ?string, score: int, error: ?string} */
    public function email(Account $account, string $name, string $company): array
    {
        $nothing = ['email' => null, 'score' => 0, 'error' => null];

        try {
            $answer = Http::timeout(15)->withHeaders(['X-API-KEY' => OutsideServices::get($account, 'hunter_key')])
                ->get('https://api.hunter.io/v2/email-finder', ['full_name' => $name, 'company' => $company]);
        } catch (Throwable $exception) {
            report($exception);

            return ['error' => 'Hunter could not be reached.'] + $nothing;
        }

        if (! $answer->successful()) {
            return ['error' => str($answer->json('errors.0.details') ?? 'Hunter answered '.$answer->status())->limit(200)->toString()] + $nothing;
        }

        $email = $answer->json('data.email');

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? ['email' => $email, 'score' => (int) $answer->json('data.score')] + $nothing : $nothing;
    }
}
