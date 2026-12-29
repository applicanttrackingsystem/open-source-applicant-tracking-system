<?php

namespace App\Filament\Pages;

use App\Models\Role;
use App\Models\User;
use App\Support\Onboarding as OnboardingState;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Onboarding extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'onboarding';

    protected static ?string $title = 'Get started';

    protected static string $layout = 'filament-panels::components.layout.base';

    protected string $view = 'filament.pages.onboarding';

    /** Screens in order. The invite screen carries no number. */
    public const STEPS = ['system_type', 'start', 'role', 'invite', 'experience'];

    public int $step = 0;

    public ?string $systemType = null;

    public ?string $start = null;

    public ?string $role = null;

    public ?string $experience = null;

    public ?string $source = null;

    /** @var array<int, string> */
    public array $emails = ['', ''];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function mount(): void
    {
        $account = auth()->user()->account;

        $this->systemType = $account->account_type;
        $this->start = $account->setting('onboarding.start');
        $this->role = $account->setting('onboarding.role');
        $this->experience = $account->setting('onboarding.experience');
        $this->source = $account->setting('onboarding.source');
    }

    public function currentStep(): string
    {
        return self::STEPS[max(0, min($this->step, count(self::STEPS) - 1))];
    }

    public function next(): void
    {
        $this->validate($this->stepRules($this->currentStep()));
        $this->step++;
    }

    public function back(): void
    {
        $this->step = max(0, $this->step - 1);
    }

    public function addEmail(): void
    {
        if (count($this->emails) < 10) {
            $this->emails[] = '';
        }
    }

    public function skipInvite(): void
    {
        $this->emails = ['', ''];
        $this->resetValidation();
        $this->step++;
    }

    public function invite(): void
    {
        $this->validate([
            'emails' => ['array', 'max:10'],
            'emails.*' => ['nullable', 'email', 'max:255', 'distinct'],
        ], attributes: ['emails.*' => 'email address']);

        $emails = array_values(array_filter(array_map(fn (string $email): string => Str::lower(trim($email)), $this->emails)));

        if ($emails === []) {
            $this->addError('emails.0', 'Enter at least one email address, or choose to do it later.');

            return;
        }

        $admin = auth()->user();
        $recruiter = Role::query()->where('account_id', $admin->account_id)->where('name', 'Recruiter')->first();
        $invited = 0;

        foreach ($emails as $email) {
            if (User::withTrashed()->where('email', $email)->exists()) {
                continue;
            }

            $user = DB::transaction(function () use ($admin, $recruiter, $email): User {
                $name = Str::headline(Str::before($email, '@'));
                $user = User::query()->where('account_id', auth()->user()?->account_id)->create([
                    'account_id' => $admin->account_id,
                    'name' => $name,
                    'first_name' => $name,
                    'email' => $email,
                    'password' => Str::password(40),
                    'is_active' => true,
                ]);

                if ($recruiter) {
                    $user->roles()->attach($recruiter);
                }

                return $user;
            });

            $token = Password::broker(Filament::getAuthPasswordBroker())->createToken($user);
            $notification = app(ResetPassword::class, ['token' => $token]);
            $notification->url = Filament::getResetPasswordUrl($token, $user);
            $user->notify($notification);
            $invited++;
        }

        $skipped = count($emails) - $invited;

        Notification::make()
            ->title($invited.' '.Str::plural('invitation', $invited).' sent')
            ->body($skipped > 0 ? $skipped.' skipped: a user with that email already exists.' : null)
            ->success()
            ->send();

        $this->emails = ['', ''];
        $this->step++;
    }

    public function finish(): void
    {
        foreach (self::STEPS as $index => $step) {
            if ($step !== 'invite' && validator($this->all(), $this->stepRules($step))->fails()) {
                $this->step = $index;
                $this->validate($this->stepRules($step));
            }
        }

        $account = auth()->user()->account;
        $account->update(['account_type' => $this->systemType]);

        OnboardingState::save($account, [
            'start' => $this->start,
            'role' => $this->role,
            'experience' => $this->experience,
            'source' => $this->source,
            'completed_at' => now()->toIso8601String(),
            'welcome_dismissed_at' => null,
        ]);

        $this->redirect(Dashboard::getUrl());
    }

    /** @return array<string, array<int, mixed>> */
    protected function stepRules(string $step): array
    {
        return match ($step) {
            'system_type' => ['systemType' => ['required', Rule::in(array_keys(OnboardingState::SYSTEM_TYPES))]],
            'start' => ['start' => ['required', Rule::in(array_keys(OnboardingState::STARTS))]],
            'role' => ['role' => ['required', Rule::in(OnboardingState::ROLES)]],
            'experience' => [
                'experience' => ['required', Rule::in(OnboardingState::EXPERIENCE)],
                'source' => ['required', Rule::in(OnboardingState::SOURCES)],
            ],
            default => [],
        };
    }
}
