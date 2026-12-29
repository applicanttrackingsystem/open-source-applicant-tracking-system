<?php

namespace App\Filament\Vendor;

use App\Models\Attachment;
use App\Models\Job;
use App\Models\Vendor;
use App\Models\VendorSubmission;
use App\Services\CareerApplications;
use App\Services\Notifier;
use App\Support\FeatureFlags;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The page an agency opens from its private link. It sees its own jobs and its own candidates, nothing else. */
class VendorPortal extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public const PER_HOUR = 30;

    #[Locked]
    public int $vendorId;

    #[Locked]
    public string $key;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public bool $sent = false;

    public function boot(): void
    {
        FilamentColor::register(['primary' => Color::Blue]);
    }

    public function mount(int $vendor, string $key): void
    {
        $this->vendorId = $vendor;
        $this->key = $key;
        $this->vendor();
        $this->form->fill();
    }

    /** Checked on every request, so a new link or a switched off agency shuts the old page at once. */
    private function vendor(): Vendor
    {
        $vendor = Vendor::query()->withoutGlobalScope('account')->where('is_active', true)->findOrFail($this->vendorId);
        abort_unless(hash_equals($vendor->portal_key, $this->key) && FeatureFlags::enabled('vendors', $vendor->account), 404);

        return $vendor;
    }

    /** @return Builder<Job> */
    private function jobs(Vendor $vendor): Builder
    {
        return Job::query()->withoutGlobalScopes(['account', Job::CLIENT_SCOPE])
            ->where('account_id', $vendor->account_id)
            ->whereIn('id', $vendor->jobs()->withoutGlobalScopes(['account', Job::CLIENT_SCOPE])->select('jobs.id'))
            ->where('is_archived', false)->where('status', 'active');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(2)->components([
            Select::make('job_id')->label('Job')->required()->native(false)->columnSpanFull()
                ->options(fn () => $this->jobs($this->vendor())->pluck('position_name', 'id')),
            TextInput::make('full_name')->label('Full name')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(254),
            TextInput::make('phone')->tel()->maxLength(30),
            TextInput::make('location')->maxLength(255),
            FileUpload::make('resume')->helperText('PDF or Word, up to 10 MB.')->required()->columnSpanFull()
                ->disk(Attachment::DISK)->directory('attachments/candidates')->visibility('private')
                ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                ->maxSize(10240)->storeFileNamesIn('resume_name'),
            Textarea::make('message')->label('Why are they a good fit?')->rows(3)->maxLength(2000)->columnSpanFull(),
            Checkbox::make('consent')->label('This person agreed that we send you their details.')->accepted()->columnSpanFull(),
        ]);
    }

    public function submit(CareerApplications $applications): void
    {
        $vendor = $this->vendor();
        $limit = 'vendor-'.$vendor->id;

        if (RateLimiter::tooManyAttempts($limit, self::PER_HOUR)) {
            throw ValidationException::withMessages(['data.email' => 'Too many candidates in one hour. Try again later.']);
        }

        $data = $this->form->getState();
        $job = $this->jobs($vendor)->findOrFail($data['job_id']);
        RateLimiter::hit($limit, 3600);

        $candidate = $applications->apply($job, [
            'full_name' => $data['full_name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'location' => $data['location'] ?? null, 'message' => null,
        ], $data['resume'], $data['resume_name'] ?? null, 'Vendor', false);

        $theirs = $vendor->submissions()->withoutGlobalScope('account')->where('candidate_id', $candidate->id)->where('was_known', false)->exists();

        VendorSubmission::query()->withoutGlobalScope('account')->firstOrCreate(
            ['vendor_id' => $vendor->id, 'job_id' => $job->id, 'candidate_id' => $candidate->id],
            ['account_id' => $vendor->account_id, 'submitted_name' => $data['full_name'], 'was_known' => ! $candidate->wasRecentlyCreated && ! $theirs, 'message' => $data['message'] ?? null],
        );
        Notifier::send($job->owner, 'assignments', $vendor->name.' sent a candidate', $data['full_name'].' for '.$job->position_name);

        $this->form->fill();
        $this->sent = true;
    }

    public function render(): View
    {
        $vendor = $this->vendor();

        return view('filament.vendor.portal', [
            'vendor' => $vendor,
            'jobs' => $this->jobs($vendor)->get(),
            // Relations are read without the account filter: nobody is signed in here.
            'submissions' => $vendor->submissions()->withoutGlobalScope('account')->with(['job' => fn ($query) => $query->withoutGlobalScopes(['account', Job::CLIENT_SCOPE])])->latest('id')->limit(100)->get(),
        ])->layout('filament.career.layout', ['company' => $vendor->account->name, 'heading' => 'Agency page of']);
    }
}
