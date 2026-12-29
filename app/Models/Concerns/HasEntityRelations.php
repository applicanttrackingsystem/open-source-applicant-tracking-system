<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use App\Models\Attachment;
use App\Models\EmailMessage;
use App\Models\HistoryLog;
use App\Models\Note;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasEntityRelations
{
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'entity')->latest();
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'entity')->latest('starts_at');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'entity')->latest('uploaded_at');
    }

    public function history(): MorphMany
    {
        return $this->morphMany(HistoryLog::class, 'entity')->latest('created_at');
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(EmailMessage::class, 'entity')->latest('sent_at');
    }
}
