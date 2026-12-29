<?php

namespace App\Filament\Career;

use App\Models\Job;
use App\Services\CareerApplications;
use App\Support\FeatureFlags;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** The same guarded public form as applying, filled in by a friend or colleague. */
class ReferCandidate extends CareerJob
{
    public function mount(string $slug, int $job): void
    {
        $this->allowed($slug);
        parent::mount($slug, $job);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('About you')->columns(2)->schema([
                TextInput::make('referrer_name')->label('Your name')->required()->maxLength(255),
                TextInput::make('referrer_email')->label('Your email')->email()->required()->maxLength(254),
            ]),
            Section::make('Who do you recommend?')->columns(2)->schema([
                TextInput::make('full_name')->label('Full name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(254),
                TextInput::make('phone')->tel()->maxLength(30),
                $this->resumeField(),
                Textarea::make('message')->label('Why are they a good fit?')->rows(4)->maxLength(2000)->columnSpanFull(),
            ]),
            $this->humanCheck(),
            Checkbox::make('consent')->label('They know that I am sharing their details.')->accepted()->helperText(fn () => $this->privacyLink()),
        ]);
    }

    protected function store(CareerApplications $careers, Job $job, array $data): void
    {
        $this->allowed($this->slug);
        $careers->refer($job, [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
            'referrer_name' => $data['referrer_name'],
            'referrer_email' => $data['referrer_email'],
        ], $data['resume'] ?? null, $data['resume_name'] ?? null);
    }

    private function allowed(string $slug): void
    {
        abort_unless(FeatureFlags::enabled('referrals', app(CareerApplications::class)->page($slug)->account), 404);
    }
}
