<?php

namespace App\Filament\Interview;

use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Note;
use App\Services\Transcriber;
use App\Support\OutsideServices;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** The candidate's page, reached only through the signed link. One submission. */
class AnswerInterview extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    #[Locked]
    public int $interviewId;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<int, TemporaryUploadedFile> one recording for each question */
    public array $recordings = [];

    /** The transcription service named on the page when it was opened. */
    #[Locked]
    public ?string $toldAbout = null;

    public function boot(): void
    {
        FilamentColor::register(['primary' => Color::Blue]);
    }

    public function mount(int $interview): void
    {
        $found = $this->find($interview);
        $this->interviewId = $found->id;
        $this->toldAbout = $found->mode === 'voice' && OutsideServices::transcribeReady($found->account) ? Transcriber::service($found->account) : null;
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $interview = $this->find($this->interviewId);

        return $schema->statePath('data')->components(
            collect($interview->mode === 'voice' ? [] : $interview->questions)
                ->map(fn (string $question, int $index) => Textarea::make("answer_{$index}")->label($question)->rows(4)->maxLength(3000)->required())
                ->all(),
        );
    }

    public function submit(): void
    {
        $interview = $this->find($this->interviewId);

        if ($interview->submitted_at) {
            return;
        }

        $voice = $interview->mode === 'voice';
        $data = $voice ? $this->checkRecordings($interview) : $this->form->getState();

        // Two quick clicks must not leave two sets of answers.
        $first = Interview::query()->withoutGlobalScope('account')->whereKey($interview->id)->whereNull('submitted_at')->update(['submitted_at' => now()]);

        if ($first === 0) {
            return;
        }

        $match = JobMatch::query()->withoutGlobalScopes(['account', JobMatch::CLIENT_SCOPE])->findOrFail($interview->match_id);
        $answers = collect($interview->questions)->keys()
            ->map(fn (int $index): string => $voice ? $this->keepRecording($interview, $match, $index, $data[$index]) : (string) ($data["answer_{$index}"] ?? ''))->all();
        // Written once more through the model, so whoever asked is told.
        $interview->setRawAttributes(['submitted_at' => null] + $interview->getAttributes(), true);
        $interview->update(['answers' => $answers, 'submitted_at' => now(), 'transcribe' => $voice ? $this->toldAbout : null]);

        $job = Job::query()->withoutGlobalScopes(['account', Job::CLIENT_SCOPE])->find($match->job_id);
        $body = ($voice ? 'Voice' : 'Written')." interview for {$job?->position_name}".($voice ? "\nListen to the answers under Attachments." : '')."\n\n".collect($interview->questions)
            ->map(fn (string $question, int $index) => $question."\n".$answers[$index])
            ->implode("\n\n");

        Note::query()->create([
            'account_id' => $interview->account_id,
            'entity_type' => (new Candidate)->getMorphClass(),
            'entity_id' => $match->candidate_id,
            'body' => $body,
            'visibility' => 'private',
            'created_by' => $interview->created_by,
        ]);

        if ($interview->transcribe) {
            // The candidate does not wait for this. The schedule tries again if it fails.
            app(Transcriber::class)->later($interview);
        }
    }

    /** @return array<int, TemporaryUploadedFile> */
    private function checkRecordings(Interview $interview): array
    {
        $rules = collect($interview->questions)->keys()->mapWithKeys(fn (int $index) => ["recordings.{$index}" => ['required', 'file', 'max:12288', 'mimetypes:audio/webm,video/webm,audio/ogg,video/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a,audio/aac']])->all();
        $this->validate($rules, ['required' => 'Record an answer first.', 'mimetypes' => 'This recording cannot be used. Record it again.', 'max' => 'This recording is too long.']);

        return $this->recordings;
    }

    private function keepRecording(Interview $interview, JobMatch $match, int $index, TemporaryUploadedFile $file): string
    {
        $type = (string) $file->getMimeType();
        $extension = str_contains($type, 'mp4') || str_contains($type, 'm4a') || str_contains($type, 'aac') ? 'm4a' : (str_contains($type, 'ogg') ? 'ogg' : 'webm');
        $name = 'Interview answer '.($index + 1).'.'.$extension;

        Attachment::query()->create([
            'account_id' => $interview->account_id,
            'entity_type' => (new Candidate)->getMorphClass(),
            'entity_id' => $match->candidate_id,
            'kind' => 'attachment',
            'file_name' => $name,
            'storage_path' => $file->storeAs('attachments/interviews', Str::random(40).'.'.$extension, Attachment::DISK),
            'interview_id' => $interview->id,
            'uploaded_by' => $interview->created_by,
            'uploaded_at' => now(),
        ]);

        return $name;
    }

    public function render(): View
    {
        $interview = $this->find($this->interviewId);
        $account = $interview->account;

        return view('filament.interview.answer', ['interview' => $interview])
            ->layout('filament.career.layout', ['company' => $account->name, 'heading' => 'Interview for']);
    }

    private function find(int $id): Interview
    {
        return Interview::query()->withoutGlobalScope('account')->findOrFail($id);
    }
}
