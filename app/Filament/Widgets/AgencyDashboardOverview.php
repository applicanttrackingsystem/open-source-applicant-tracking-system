<?php

namespace App\Filament\Widgets;

use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Role;
use App\Models\User;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Hash;

class AgencyDashboardOverview extends Widget
{
    protected string $view = 'filament.widgets.agency-dashboard-overview';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public string $range = 'last_7_days';

    public function getHeaderActions(): array
    {
        return [
            Action::make('createUser')
                ->label('Create user')
                ->icon('heroicon-o-user-plus')
                ->color('primary')
                ->form([
                    FileUpload::make('avatar_path')->label('Profile image')->image()->acceptedFileTypes(Attachment::PICTURES)->avatar()->disk('public')->directory('users')->maxSize(2048),
                    TextInput::make('full_name')->label('Full name')->required()->maxLength(225),
                    TextInput::make('display_name')->label('Display name')->required()->maxLength(225),
                    TextInput::make('email')->email()->required()->unique('users', 'email')->maxLength(225),
                    Select::make('role')->options(fn (): array => Role::query()->where('account_id', auth()->user()?->account_id)->orderBy('name')->pluck('name', 'name')->all())->required()->native(false),
                    TextInput::make('location')->maxLength(225),
                    TextInput::make('password')->password()->revealable()->required()->minLength(8)->maxLength(225),
                ])
                ->action(function (array $data): void {
                    $names = preg_split('/\s+/', trim($data['full_name'])) ?: [];
                    $user = User::query()->where('account_id', auth()->user()?->account_id)->create([
                        'account_id' => auth()->user()->account_id,
                        'name' => $data['display_name'],
                        'first_name' => $names[0] ?? $data['display_name'],
                        'last_name' => implode(' ', array_slice($names, 1)),
                        'email' => $data['email'],
                        'avatar_path' => $data['avatar_path'] ?? null,
                        'password' => Hash::make($data['password']),
                        'is_active' => true,
                        'preferences' => ['location' => $data['location'] ?? null],
                    ]);
                    if ($role = Role::query()->where('account_id', auth()->user()->account_id)->where('name', $data['role'])->first()) {
                        $user->roles()->sync([$role->id]);
                    }
                    Notification::make()->title('User created')->body('An invitation can now be sent from user administration.')->success()->send();
                }),
        ];
    }

    public function setRange(string $range): void
    {
        $this->range = $range;
    }

    public function refreshDashboard(): void
    {
        $this->dispatch('$refresh');
    }

    public function getDashboardData(): array
    {
        [$from, $until] = $this->period();
        $accountId = auth()->user()->account_id;
        $matches = JobMatch::query()->where('is_dropped', false)->whereBetween('created_at', [$from, $until]);

        return [
            'notifications' => auth()->user()->notifications()->whereNull('read_at')->latest()->limit(5)->get(),
            'performers' => User::query()->where('account_id', $accountId)->get()->map(fn (User $user) => [
                'name' => $user->displayName(),
                'placements' => JobMatch::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->count(),
                'candidates' => Candidate::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->count(),
                'jobs' => Job::query()->where('owner_id', $user->id)->whereBetween('created_at', [$from, $until])->count(),
                'actions' => Activity::query()->where('created_by', $user->id)->whereBetween('starts_at', [$from, $until])->count(),
            ])->sortByDesc('placements')->values()->take(5),
            'metrics' => [
                'placements' => (clone $matches)->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->count(),
                'candidates' => Candidate::query()->whereBetween('created_at', [$from, $until])->count(),
                'jobs' => Job::query()->whereBetween('created_at', [$from, $until])->count(),
                'actions' => Activity::query()->whereBetween('starts_at', [$from, $until])->count(),
            ],
            'recentCandidates' => Candidate::query()->latest()->limit(5)->get(),
            'recentJobs' => Job::query()->latest()->limit(5)->get(),
            'activities' => Activity::query()->with('author')->where('starts_at', '>=', now()->subDays(30))->latest('starts_at')->limit(6)->get(),
            'jobs' => Job::query()->where('is_archived', false)->orderByDesc('status')->limit(5)->get(),
            'performance' => [
                'Created' => Candidate::query()->where('created_by', auth()->id())->whereBetween('created_at', [$from, $until])->count(),
                'Owned' => Candidate::query()->where('owner_id', auth()->id())->count(),
                'Added to a job' => JobMatch::query()->where('owner_id', auth()->id())->whereBetween('created_at', [$from, $until])->count(),
                'Dropped' => JobMatch::query()->where('owner_id', auth()->id())->where('is_dropped', true)->whereBetween('created_at', [$from, $until])->count(),
                Terminology::placedWord() => JobMatch::query()->where('owner_id', auth()->id())->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->whereBetween('created_at', [$from, $until])->count(),
            ],
        ];
    }

    protected function period(): array
    {
        return match ($this->range) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'last_week' => [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()],
            default => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
        };
    }
}
