<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use App\Services\CareerApplications;
use App\Support\JobBoards;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/** Feeds that other services read on a schedule. */
class FeedController extends Controller
{
    /** Open jobs in the XML shape job boards and aggregators import. */
    public function jobs(string $slug, CareerApplications $careers): Response
    {
        $page = $careers->page($slug);
        $board = request()->query('board');
        // A board that was switched off gets nothing, even if it kept the address.
        abort_if($board !== null && ! (is_string($board) && JobBoards::enabled($page->account, $board)), 404);
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><source/>');
        $xml->addChild('publisher', htmlspecialchars($page->account->name, ENT_XML1));

        foreach ($careers->jobs($page)->latest()->limit(500)->get() as $job) {
            $node = $xml->addChild('job');
            $values = [
                'title' => $job->position_name,
                'referencenumber' => (string) $job->id,
                'date' => $job->created_at?->toRfc2822String(),
                'url' => route('careers.job', ['slug' => $slug, 'job' => $job->id] + ($board ? ['source' => $board] : [])),
                'company' => $page->account->name,
                'city' => $job->location,
                'remotetype' => $job->is_remote ? 'Fully remote' : null,
                'jobtype' => $job->contract_type,
                'description' => trim(strip_tags((string) $job->description)),
            ];

            foreach (array_filter($values, fn ($value) => filled($value)) as $name => $value) {
                $node->addChild($name, htmlspecialchars((string) $value, ENT_XML1));
            }
        }

        return response($xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** One person's activities, for Google, Outlook or Apple Calendar to subscribe to. */
    public function calendar(int $user, string $token): Response
    {
        $owner = User::query()->findOrFail($user);
        $saved = $owner->preferences['calendar_token'] ?? null;
        abort_unless($owner->is_active && is_string($saved) && hash_equals($saved, $token), 404);

        $activities = Activity::query()->withoutGlobalScope('account')
            ->where('account_id', $owner->account_id)
            ->where('starts_at', '>=', now()->subMonths(3))
            ->where(fn ($query) => $query->where('created_by', $owner->id)
                ->orWhereHas('assignees', fn ($query) => $query->whereKey($owner->id)))
            ->orderBy('starts_at')
            ->limit(1000)
            ->get();

        $time = fn (Carbon $at): string => $at->copy()->utc()->format('Ymd\THis\Z');
        $text = fn (?string $value): string => str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], (string) $value);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Open ATS//Activities//EN', 'X-WR-CALNAME:Open ATS'];

        foreach ($activities as $activity) {
            array_push($lines,
                'BEGIN:VEVENT',
                'UID:activity-'.$activity->id.'@open-ats',
                'DTSTAMP:'.$time($activity->updated_at ?? $activity->starts_at),
                'DTSTART:'.$time($activity->starts_at),
                'DTEND:'.$time($activity->starts_at->copy()->addMinutes($activity->duration_minutes ?: 30)),
                'SUMMARY:'.$text($activity->title),
                'LOCATION:'.$text($activity->location ?: $activity->meeting_url),
                'END:VEVENT',
            );
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=UTF-8']);
    }
}
