<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\SmsMessage;
use App\Support\OutsideServices;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Text messages through the account's own Twilio number. Every try is kept, also the ones that failed. */
class SmsSender
{
    /** @return string|null why this person cannot be texted */
    public static function obstacle(Candidate $candidate): ?string
    {
        return match (true) {
            $candidate->gdpr_consent === 'refused' || $candidate->email_consent === 'refused' => 'does not want to be contacted',
            self::number($candidate) === null => 'has no phone number with a country code, such as +91…',
            default => null,
        };
    }

    public static function number(Candidate $candidate): ?string
    {
        $number = preg_replace('/[^\d+]/', '', (string) $candidate->phone);
        $number = str_starts_with($number, '00') ? '+'.substr($number, 2) : $number;

        return preg_match('/^\+[1-9]\d{7,14}$/', $number) ? $number : null;
    }

    public function send(Candidate $candidate, string $body): SmsMessage
    {
        $account = $candidate->account;
        $sid = OutsideServices::get($account, 'twilio_sid');
        $record = ['account_id' => $account->id, 'candidate_id' => $candidate->id, 'user_id' => auth()->id(), 'to_number' => self::number($candidate), 'body' => str_replace('{{candidate.full_name}}', $candidate->full_name, $body)];

        try {
            $answer = Http::asForm()->timeout(10)
                ->withBasicAuth($sid, OutsideServices::get($account, 'twilio_token'))
                ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json', [
                    'To' => $record['to_number'], 'From' => OutsideServices::get($account, 'twilio_from'), 'Body' => $record['body'],
                ]);
            $record += $answer->successful()
                ? ['status' => 'sent', 'external_id' => $answer->json('sid')]
                : ['status' => 'failed', 'error' => Str::limit($answer->json('message') ?? 'Twilio answered '.$answer->status(), 480)];
        } catch (Throwable $exception) {
            report($exception);
            $record += ['status' => 'failed', 'error' => 'Twilio could not be reached.'];
        }

        return SmsMessage::query()->create($record);
    }
}
