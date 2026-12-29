<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Job;
use App\Support\AiSettings;
use Throwable;

/** Small writing jobs for the AI provider the workspace chose. Staff review every result. */
class AiAssist
{
    public function available(?Account $account): bool
    {
        return AiSettings::resolve($account) !== null;
    }

    public function meetingSummary(Account $account, string $transcript): ?string
    {
        return $this->ask($account, 'You write meeting notes for a recruiter. Use only what the text says. Give three short parts: Summary, Decisions, Next steps. Write "None stated" where the text has nothing. Do not judge or rank any person.', $transcript);
    }

    /** @return array<int, string> */
    public function interviewQuestions(Account $account, Job $job): array
    {
        $reply = $this->ask($account, 'You write interview questions about the work itself. Never ask about age, health, family, religion, nationality or other personal traits. Reply with five questions, one per line, with no numbering and no other text.', "Job title: {$job->position_name}\nDescription: ".str(strip_tags((string) $job->description))->limit(3000));

        return collect(preg_split('/\R/', (string) $reply))
            ->map(fn (string $line) => trim((string) preg_replace('/^[\s\-*\d.)]+/', '', $line)))
            ->filter(fn (string $line) => str_ends_with($line, '?'))
            ->take(8)->values()->all();
    }

    private function ask(Account $account, string $instructions, string $prompt): ?string
    {
        $config = AiSettings::resolve($account);

        if (! $config) {
            return null;
        }

        try {
            return AiSettings::ask($config, $instructions, [], str($prompt)->limit(20000)->toString()) ?: null;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
