<?php

namespace App\Console\Commands;

use App\Models\Interview;
use App\Services\Transcriber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('interviews:transcribe {interview? : Only this one}')]
#[Description('Write down voice answers that could not be turned into text right after they were sent')]
class TranscribeInterviews extends Command
{
    public function handle(Transcriber $transcriber): int
    {
        Interview::query()->withoutGlobalScope('account')
            ->when($this->argument('interview'), fn ($query, $id) => $query->whereKey($id))
            ->whereNotNull('transcribe')->whereNotNull('submitted_at')->whereNull('transcribed_at')
            ->where('transcribe_tries', '<', Transcriber::MAX_TRIES)->limit(20)->get()
            ->each(fn (Interview $interview) => $transcriber->interview($interview));

        return self::SUCCESS;
    }
}
