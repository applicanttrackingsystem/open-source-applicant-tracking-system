<?php

namespace App\Support;

use App\Models\Account;
use App\Services\LocalWhisper;
use Illuminate\Support\Facades\Crypt;

/** Keys for services the account pays for or signs up to itself, stored encrypted in accounts.settings. */
class OutsideServices
{
    /** Fields that are never shown again once saved. */
    public const SECRETS = ['twilio_token', 'hunter_key', 'github_token', 'transcribe_key'];

    public const FIELDS = ['twilio_sid', 'twilio_token', 'twilio_from', 'hunter_key', 'github_token', 'transcribe_provider', 'transcribe_url', 'transcribe_model', 'transcribe_whisper', 'transcribe_key'];

    public static function get(?Account $account, string $field): ?string
    {
        $value = $account?->setting("services.{$field}");

        if (blank($value)) {
            return null;
        }

        return in_array($field, self::SECRETS, true) ? Crypt::decryptString($value) : $value;
    }

    /** @param array<string, ?string> $data a blank secret keeps the saved one */
    public static function save(Account $account, array $data): void
    {
        $settings = $account->settings ?? [];
        $saved = $settings['services'] ?? [];

        // The saved token belongs to the saved account number, not to a new one.
        if (($data['twilio_sid'] ?? null) !== ($saved['twilio_sid'] ?? null)) {
            unset($saved['twilio_token']);
        }

        // Nor may a key go to another company or address than the one it was typed for.
        foreach (['transcribe_provider', 'transcribe_url'] as $field) {
            if (($data[$field] ?? null) !== ($saved[$field] ?? null)) {
                unset($saved['transcribe_key']);
            }
        }

        foreach (self::FIELDS as $field) {
            $value = $data[$field] ?? null;

            if (in_array($field, self::SECRETS, true)) {
                if (filled($value)) {
                    $saved[$field] = Crypt::encryptString($value);
                }
            } else {
                $saved[$field] = $value;
            }
        }

        $settings['services'] = array_filter($saved, 'filled');
        $account->update(['settings' => $settings]);
    }

    public static function forget(Account $account, string $field): void
    {
        $settings = $account->settings ?? [];
        unset($settings['services'][$field]);
        $account->update(['settings' => $settings]);
    }

    public static function smsReady(?Account $account): bool
    {
        return FeatureFlags::enabled('sms', $account) && self::get($account, 'twilio_sid') && self::get($account, 'twilio_token') && self::get($account, 'twilio_from');
    }

    public static function transcribeReady(?Account $account): bool
    {
        return match (self::get($account, 'transcribe_provider')) {
            'openai', 'groq' => filled(self::get($account, 'transcribe_key')),
            'local' => LocalWhisper::ready(),
            'own' => filled(self::get($account, 'transcribe_url')),
            default => false,
        };
    }

    public static function lookupReady(?Account $account): bool
    {
        return FeatureFlags::enabled('contact_lookup', $account) && self::get($account, 'hunter_key');
    }
}
