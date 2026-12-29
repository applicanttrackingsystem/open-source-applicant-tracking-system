<?php

namespace App\Filament\Pages;

use App\Models\CopilotConversation;
use App\Models\CopilotSkill;
use App\Services\CopilotContext;
use App\Services\CopilotService;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class Copilot extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'copilot';

    protected static ?string $title = 'Copilot';

    protected string $view = 'filament.pages.copilot';

    public const SUGGESTIONS = [
        ['Evaluate candidate fit', 'Assess candidate fit for the role.', 'heroicon-o-user', 'Evaluate how well this candidate fits the role.'],
        ['Summarize candidate profile', 'Get a brief candidate overview.', 'heroicon-o-identification', 'Summarize this candidate profile.'],
        ['Improve job description', 'Enhance the clarity of your job posting.', 'heroicon-o-pencil-square', 'Improve the description of this job.'],
        ['Strengths and weaknesses', 'Identify key assets and gaps.', 'heroicon-o-scale', 'List the strengths and weaknesses of this candidate.'],
    ];

    /** The "What can I ask?" library: group => [title, description, prompt]. */
    public const PROMPTS = [
        'Candidate' => [
            ['Summarize candidate profile', "Summarize this candidate's profile.", 'Summarize this candidate profile.'],
            ['Strengths and weaknesses', "Identify the candidate's strengths and weaknesses.", 'List the strengths and weaknesses of this candidate.'],
            ['Share summary of the candidate', 'Draft a summary email for the candidate.', 'Draft an email to the :client that summarizes this candidate.'],
        ],
        'Job' => [
            ['Generate a job description', 'Write a description for the current job.', 'Write a job description for this job.'],
            ['Generate interview questions', 'Five interview questions for this job.', 'Write 5 interview questions for this job.'],
            ['Improve job description', 'Improve the current job description.', 'Improve the description of this job.'],
        ],
        'Match' => [
            ['Compare candidates', 'Compare the attached candidates.', 'Compare these candidates for the attached job.'],
            ['Evaluate the candidate', "Evaluate the candidate's fit for the job.", 'Evaluate how well this candidate fits this job.'],
            ['Identify what is missing', "What the candidate's experience lacks.", 'What is missing in this candidate experience for this job?'],
        ],
    ];

    /** @var array<int, string> Records attached to the next message, like "candidate:3". */
    public array $attached = [];

    public string $tab = 'chat';

    public string $message = '';

    public ?int $conversationId = null;

    public ?int $skillId = null;

    /** "Ask AI" on a record opens here with that record attached. */
    public function mount(): void
    {
        foreach (array_keys(CopilotContext::TYPES) as $type) {
            $id = (int) request()->query($type);

            if ($id && app(CopilotContext::class)->find($type, $id)) {
                $this->attached[] = $type.':'.$id;
            }
        }
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    /** @return Builder<CopilotConversation> */
    public function conversations(): Builder
    {
        return CopilotConversation::query()->where('user_id', Auth::id())->latest('updated_at');
    }

    public function conversation(): ?CopilotConversation
    {
        return $this->conversationId
            ? $this->conversations()->with('messages')->find($this->conversationId)
            : null;
    }

    public function skill(): ?CopilotSkill
    {
        return $this->skillId ? CopilotSkill::query()->find($this->skillId) : null;
    }

    public function openConversation(int $id): void
    {
        $conversation = $this->conversations()->findOrFail($id);

        $this->conversationId = $conversation->id;
        $this->attached = $this->lastRecords($conversation);
        $this->reset('message', 'skillId');
        $this->tab = 'chat';
    }

    public function startNew(): void
    {
        $this->reset('conversationId', 'message', 'skillId', 'attached');
        $this->tab = 'chat';
    }

    public function suggest(int $index): void
    {
        $this->message = self::SUGGESTIONS[$index][3] ?? '';

        if ($this->attached === []) {
            $this->mountAction('attach');
        }
    }

    public function useSkill(?int $id): void
    {
        $this->skillId = $id ? CopilotSkill::query()->findOrFail($id)->id : null;
        $this->tab = 'chat';
    }

    public function send(): void
    {
        $this->validate(['message' => ['required', 'string', 'max:4000']]);

        $text = trim($this->message);
        $conversation = $this->conversation() ?? CopilotConversation::query()->create([
            'user_id' => Auth::id(),
            'title' => str($text)->limit(40)->toString(),
        ]);

        $keys = $this->recordsFor($conversation, $text);
        $conversation->messages()->create(['role' => 'user', 'content' => $text, 'mentions' => $keys === [] ? null : $keys]);
        // The chips show what the chat is about, so they can be seen and removed.
        $this->attached = $keys;
        $this->reply($conversation, $text, $keys);

        $this->conversationId = $conversation->id;
        $this->message = '';
    }

    /**
     * What the question is about: the chips on the input box plus records named
     * in the text. A newly named record replaces the one carried over from the
     * previous question, unless the question asks to compare.
     *
     * @return array<int, string>
     */
    private function recordsFor(CopilotConversation $conversation, string $text): array
    {
        $type = fn (string $key): string => strtok($key, ':');
        $named = app(CopilotContext::class)->namedIn($text);
        $attached = array_values($this->attached);

        if ($named !== [] && ! preg_match('/\b(compare|both|also|versus|vs)\b/i', $text)) {
            $stale = array_diff($this->lastRecords($conversation), $named);
            $namedTypes = array_map($type, $named);
            $attached = array_filter($attached, fn (string $key): bool => ! (in_array($key, $stale) && in_array($type($key), $namedTypes)));
        }

        return array_slice(array_values(array_unique([...$attached, ...$named])), 0, 10);
    }

    /** @return array<int, string> */
    private function lastRecords(CopilotConversation $conversation): array
    {
        return $this->mentions($conversation->messages()->where('role', 'user')->reorder('id', 'desc')->first()?->mentions);
    }

    /** Asks for the record a question points at but does not have, so a model never guesses. */
    private function missingRecordQuestion(string $text, array $keys): ?string
    {
        $context = app(CopilotContext::class);
        $have = [];

        foreach ($keys as $key) {
            [$type, $id] = array_pad(explode(':', $key, 2), 2, 0);

            if ($context->find($type, (int) $id)) {
                $have[] = $type;
            }
        }

        $missing = [];

        if (preg_match('/\b(this|these) candidates?\b/i', $text) && ! in_array('candidate', $have)) {
            $missing[] = 'candidate';
        }

        if (preg_match('/\b(this|these) jobs?\b|\bfits? (the|this) (role|job)\b|\b(with|for) the (role|job)\b/i', $text) && ! in_array('job', $have)) {
            $missing[] = 'job';
        }

        if ($missing === []) {
            return null;
        }

        return 'Which '.implode(' and which ', $missing).' do you mean? Write the '
            .implode(' and ', array_map(fn (string $type) => $type === 'job' ? 'job title' : 'candidate name', $missing))
            .', or attach with the + button.';
    }

    public function regenerate(): void
    {
        $conversation = $this->conversation();
        $question = $conversation?->messages->where('role', 'user')->last();

        if (! $question) {
            return;
        }

        $conversation->messages()->where('id', '>', $question->id)->delete();
        $this->reply($conversation, $question->content, $this->mentions($question->mentions));
    }

    /** @return array<int, string> */
    public function mentions(mixed $value): array
    {
        return is_array($value) ? $value : (json_decode((string) $value, true) ?: []);
    }

    public function recordLabel(string $key): string
    {
        [$type, $id] = array_pad(explode(':', $key, 2), 2, 0);
        $record = app(CopilotContext::class)->find($type, (int) $id);

        return $record ? CopilotContext::TYPES[$type][3].': '.$record->{CopilotContext::TYPES[$type][2]} : 'Record unavailable';
    }

    public function detach(string $key): void
    {
        $this->attached = array_values(array_diff($this->attached, [$key]));
    }

    public function usePrompt(string $group, int $index): void
    {
        $this->message = Terminology::text(self::PROMPTS[$group][$index][2] ?? '');
        $this->tab = 'chat';
        $this->unmountAction();
    }

    /** @param array<int, string> $keys */
    private function reply(CopilotConversation $conversation, string $text, array $keys): void
    {
        $context = app(CopilotContext::class)->describe($keys);

        $answer = $this->missingRecordQuestion($text, $keys)
            ?? app(CopilotService::class)->answer($conversation, $text, $this->skill(), $context);

        $conversation->messages()->create(['role' => 'assistant', 'content' => $answer]);
        $conversation->touch();
    }

    public function attachAction(): Action
    {
        $fields = [];

        foreach (CopilotContext::TYPES as $type => [$model, $permission, $column, $label]) {
            $fields[] = Select::make($type)
                ->label($label)
                ->multiple()
                ->options(fn () => $model::query()->orderBy($column)->limit(200)->pluck($column, 'id'))
                ->getSearchResultsUsing(fn (string $search) => $model::query()->where($column, 'like', "%{$search}%")->limit(50)->pluck($column, 'id'))
                ->visible(fn () => (bool) Auth::user()?->hasPermission($permission));
        }

        return Action::make('attach')
            ->label('Select object')
            ->iconButton()
            ->icon('heroicon-o-plus')
            ->color('gray')
            ->modalHeading('Select object')
            ->modalSubmitActionLabel('Attach')
            ->schema($fields)
            ->action(function (array $data): void {
                foreach ($data as $type => $ids) {
                    foreach ((array) $ids as $id) {
                        $this->attached[] = $type.':'.$id;
                    }
                }

                $this->attached = array_slice(array_values(array_unique($this->attached)), 0, 10);
            });
    }

    public function helpAction(): Action
    {
        return Action::make('help')
            ->label('What can I ask?')
            ->link()
            ->modalHeading('What can I ask?')
            ->modalContent(view('filament.pages.copilot-prompts'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    public function deleteChatAction(): Action
    {
        return Action::make('deleteChat')
            ->label('Delete chat')
            ->iconButton()
            ->icon('heroicon-o-trash')
            ->color('gray')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $conversation = $this->conversations()->findOrFail($arguments['chat']);
                $conversation->delete();

                if ($this->conversationId === $conversation->id) {
                    $this->startNew();
                }
            });
    }

    public function createSkillAction(): Action
    {
        return Action::make('createSkill')
            ->label('Create new skill')
            ->icon('heroicon-m-plus')
            ->schema($this->skillFields())
            ->action(function (array $data): void {
                CopilotSkill::query()->create([...$data, 'created_by' => Auth::id()]);
            });
    }

    public function editSkillAction(): Action
    {
        return Action::make('editSkill')
            ->label('Edit')
            ->link()
            ->schema($this->skillFields())
            ->fillForm(fn (array $arguments): array => CopilotSkill::query()->findOrFail($arguments['skill'])->only(['name', 'instructions']))
            ->action(fn (array $data, array $arguments) => $this->ownSkill($arguments['skill'])->update($data));
    }

    public function deleteSkillAction(): Action
    {
        return Action::make('deleteSkill')
            ->label('Delete')
            ->link()
            ->color('danger')
            ->requiresConfirmation()
            ->action(fn (array $arguments) => $this->ownSkill($arguments['skill'])->delete());
    }

    public function canManageSkill(CopilotSkill $skill): bool
    {
        return (int) $skill->created_by === (int) Auth::id() || (bool) Auth::user()?->isAdmin();
    }

    private function ownSkill(int|string $id): CopilotSkill
    {
        $skill = CopilotSkill::query()->findOrFail($id);
        abort_unless($this->canManageSkill($skill), 403);

        return $skill;
    }

    /** @return array<int, TextInput|Textarea> */
    private function skillFields(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(150),
            Textarea::make('instructions')->required()->rows(8)->maxLength(10000),
        ];
    }
}
