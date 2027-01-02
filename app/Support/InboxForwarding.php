<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Support\Str;

/**
 * The per-workspace address that candidate emails are forwarded to.
 *
 * Address shape: candidates+<token>@<inbound domain>. The token is random and
 * per account, so the address alone identifies the workspace. The feature is
 * off until both the inbound domain and the shared secret are configured.
 */
class InboxForwarding
{
    public static function enabled(): bool
    {
        return filled(config('mail.inbound.domain')) && filled(config('mail.inbound.secret'));
    }

    /** The workspace's forwarding address, creating its token on first use. Null when not configured. */
    public static function address(Account $account): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        return 'candidates+'.self::token($account).'@'.self::domain();
    }

    public static function token(Account $account): string
    {
        if (blank($account->forwarding_token)) {
            $account->forceFill(['forwarding_token' => Str::lower(Str::random(24))])->save();
        }

        return $account->forwarding_token;
    }

    /**
     * The account a message was forwarded to, found by the token in any recipient.
     *
     * @param  array<int, string>  $recipients  every To/Cc address on the message
     */
    public static function accountForRecipients(array $recipients): ?Account
    {
        if (! self::enabled()) {
            return null;
        }

        foreach ($recipients as $address) {
            if ($token = self::tokenFromAddress($address)) {
                $account = Account::query()->where('forwarding_token', $token)->first();

                if ($account) {
                    return $account;
                }
            }
        }

        return null;
    }

    /** Pulls the token out of candidates+<token>@<our domain>, case-insensitively. */
    public static function tokenFromAddress(string $address): ?string
    {
        $address = Str::lower(trim($address));

        if (! str_ends_with($address, '@'.Str::lower(self::domain()))) {
            return null;
        }

        $local = Str::before($address, '@');

        if (! str_contains($local, '+')) {
            return null;
        }

        $token = Str::afterLast($local, '+');

        return $token !== '' ? $token : null;
    }

    private static function domain(): string
    {
        return (string) config('mail.inbound.domain');
    }
}
