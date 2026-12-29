<?php

namespace App\Support;

use App\Models\Account;

/**
 * Boards that read an XML address you give them. Each one decides for itself
 * whether to accept a feed, so nothing here claims a job is live on them.
 */
class JobBoards
{
    public const BOARDS = [
        'indeed' => ['Indeed', 'Ask their employer support to add an XML job feed.'],
        'jooble' => ['Jooble', 'Send the address through their partner form.'],
        'adzuna' => ['Adzuna', 'Send the address through their publisher contact.'],
        'talent' => ['Talent.com', 'Send the address through their employer contact.'],
        'jora' => ['Jora', 'Ask their support to index your feed.'],
        'other' => ['Another board', 'Any site that imports jobs from an XML address.'],
    ];

    public static function enabled(?Account $account, string $board): bool
    {
        return array_key_exists($board, self::BOARDS) && (bool) $account?->setting("job_boards.{$board}");
    }
}
