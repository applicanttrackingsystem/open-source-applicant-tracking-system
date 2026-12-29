<?php

namespace App\Support;

use App\Models\Account;
use App\Models\AccountTerminology;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class Terminology
{
    protected static function account(): ?Account
    {
        $user = Auth::user();

        return $user instanceof User ? $user->account : null;
    }

    public static function for(string $key, string $field = 'singular'): string
    {
        $account = static::account();

        if (! $account) {
            return static::fallback($key, $field);
        }

        return Cache::remember(
            "terminology:{$account->id}:{$key}:{$field}",
            now()->addMinutes(5),
            function () use ($account, $key, $field) {
                $term = AccountTerminology::query()
                    ->where('account_id', $account->id)
                    ->where('term_key', $key)
                    ->first();

                $value = $term?->{$field};

                // A saved value that is just another account type's default is not a customisation,
                // so switching between agency and company must not leave the old wording behind.
                if (! $value || static::isTypeDefault($key, $field, $value)) {
                    return static::fallback($key, $field);
                }

                return $value;
            }
        );
    }

    public static function organization(): string
    {
        return static::for('organization');
    }

    public static function organizations(): string
    {
        return static::for('organization', 'plural');
    }

    public static function placement(): string
    {
        return static::for('placement');
    }

    public static function placements(): string
    {
        return static::for('placement', 'plural');
    }

    public static function isAgency(): bool
    {
        return static::account()?->account_type === 'agency';
    }

    public static function isCompany(): bool
    {
        return ! static::isAgency();
    }

    /** KPI word: Placed for agency, Hired for company. */
    public static function placedWord(): string
    {
        return static::isAgency() ? 'Placed' : 'Hired';
    }

    /**
     * Fills the words that differ by system type into a sentence:
     * :client :clients :placement :placements (nouns, renamable), :hire and :placed.
     * A capital first letter in the token gives a capital word.
     */
    public static function text(string $template): string
    {
        return preg_replace_callback('/:(clients|client|placements|placement|placed|hire)\b/i', function (array $found): string {
            $token = strtolower($found[1]);
            $word = match ($token) {
                'client' => static::organization(),
                'clients' => static::organizations(),
                'placement' => static::placement(),
                'placements' => static::placements(),
                'placed' => static::placedWord(),
                'hire' => static::isAgency() ? 'placement' : 'hire',
            };

            return ctype_upper($found[1][0]) ? ucfirst($word) : mb_strtolower($word);
        }, $template);
    }

    public static function flush(?int $accountId = null): void
    {
        $accountId ??= static::account()?->id;

        if (! $accountId) {
            return;
        }

        foreach (['organization', 'placement'] as $key) {
            foreach (['singular', 'plural'] as $field) {
                Cache::forget("terminology:{$accountId}:{$key}:{$field}");
            }
        }
    }

    protected static function isTypeDefault(string $key, string $field, string $value): bool
    {
        $defaults = match ($key) {
            'organization' => ['Client', 'Department'],
            'placement' => ['Placement', 'Employee'],
            default => [],
        };

        if ($field === 'plural') {
            $defaults = array_map(fn (string $word): string => $word.'s', $defaults);
        }

        return in_array($value, $defaults, true);
    }

    protected static function fallback(string $key, string $field): string
    {
        $label = match ($key) {
            'organization' => static::isCompany() ? 'Department' : 'Client',
            'placement' => static::isCompany() ? 'Employee' : 'Placement',
            default => ucfirst(str_replace('_', ' ', $key)),
        };

        return $field === 'plural' ? $label.'s' : $label;
    }
}
