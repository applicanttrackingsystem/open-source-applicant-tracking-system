<?php

namespace App\Filament\Career;

use App\Models\Attachment;
use App\Models\Job;
use App\Services\CareerApplications;
use App\Support\FeatureFlags;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CareerJob extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public const APPLICATIONS_PER_HOUR = 5;

    #[Locked]
    public string $slug;

    #[Locked]
    public int $jobId;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Left empty by people, filled in by form-filling bots. */
    public string $website = '';

    public bool $sent = false;

    /** A small sum that people answer at a glance and simple bots skip. */
    #[Locked]
    public int $first = 0;

    #[Locked]
    public int $second = 0;

    /** Set before anything renders, or the form picks the default colour first. */
    public function boot(): void
    {
        CareerTheme::apply($this->slug ?? request()->route('slug'));
    }

    public function mount(string $slug, int $job): void
    {
        $this->slug = $slug;
        $this->jobId = $job;
        $careers = app(CareerApplications::class);
        $careers->jobs($careers->page($slug))->findOrFail($job);
        $this->first = random_int(2, 9);
        $this->second = random_int(2, 9);
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(2)->components([
            TextInput::make('full_name')->label('Full name')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(255),
            TextInput::make('phone')->tel()->maxLength(30)->required(fn (): bool => (bool) $this->theme()['phone_required']),
            TextInput::make('location')->maxLength(255),
            $this->resumeField()->required(fn (): bool => (bool) $this->theme()['resume_required']),
            Textarea::make('message')->label('Message')->rows(4)->maxLength(2000)->columnSpanFull(),
            $this->humanCheck(),
            Checkbox::make('consent')->accepted()->columnSpanFull()
                ->label('I agree that my details are stored and used for recruitment.')
                ->helperText(fn (): ?HtmlString => $this->privacyLink()),
        ]);
    }

    protected function resumeField(): FileUpload
    {
        return FileUpload::make('resume')
            ->label('Resume')
            ->helperText('PDF or Word, up to 10 MB.')
            ->disk(Attachment::DISK)
            ->directory('attachments/candidates')
            ->visibility('private')
            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
            ->maxSize(10240)
            ->storeFileNamesIn('resume_name')
            ->columnSpanFull();
    }

    protected function humanCheck(): TextInput
    {
        return TextInput::make('answer')
            ->label(fn (): string => "Human check: what is {$this->first} + {$this->second}?")
            ->numeric()
            ->required()
            ->rule(fn () => function (string $attribute, $value, $fail): void {
                if ((int) $value !== $this->first + $this->second) {
                    $fail('That sum is not right.');
                }
            });
    }

    protected function privacyLink(): ?HtmlString
    {
        $url = $this->theme()['privacy_url'];

        return filled($url) ? new HtmlString('<a class="underline" target="_blank" rel="noopener" href="'.e($url).'">Privacy policy</a>') : null;
    }

    /** @return array<string, mixed> */
    protected function theme(): array
    {
        return CareerApplications::theme(app(CareerApplications::class)->page($this->slug));
    }

    public function apply(CareerApplications $careers): void
    {
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $key = 'career-apply:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::APPLICATIONS_PER_HOUR)) {
            throw ValidationException::withMessages(['data.email' => 'Too many applications from here. Try again later.']);
        }

        $data = $this->form->getState();
        $job = $careers->jobs($careers->page($this->slug))->findOrFail($this->jobId);
        RateLimiter::hit($key, 3600);

        $this->store($careers, $job, $data);
        $this->sent = true;
    }

    /** @param array<string, mixed> $data */
    protected function store(CareerApplications $careers, Job $job, array $data): void
    {
        $careers->apply($job, [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'location' => $data['location'] ?? null,
            'message' => $data['message'] ?? null,
        ], $data['resume'] ?? null, $data['resume_name'] ?? null);
    }

    public function render(CareerApplications $careers): View
    {
        $page = $careers->page($this->slug);
        $job = $careers->jobs($page)->findOrFail($this->jobId);

        return view('filament.career.job', [
            'job' => $job,
            'theme' => CareerApplications::theme($page),
            'referring' => static::class !== self::class,
            'mayRefer' => FeatureFlags::enabled('referrals', $page->account),
            'posting' => JobPosting::for($job, $page),
        ])->layout('filament.career.layout', ['company' => $page->account->name, 'theme' => CareerApplications::theme($page), 'title' => $job->position_name]);
    }
}
