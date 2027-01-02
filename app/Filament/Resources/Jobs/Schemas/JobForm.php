<?php

namespace App\Filament\Resources\Jobs\Schemas;

use App\Enums\JobStatus;
use App\Filament\Resources\Organizations\Schemas\OrganizationForm;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobPipeline;
use App\Models\Organization;
use App\Models\User;
use App\Support\CustomFields;
use App\Support\DisplayPreferences;
use App\Support\LocationSuggestions;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JobForm
{
    public static function configure(Schema $schema): Schema
    {
        $client = Str::lower(Terminology::organization());

        return $schema->components(array_merge([
            Section::make('Basic information')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    TextInput::make('position_name')
                        ->label('Position name')
                        ->required()
                        ->maxLength(255)
                        ->validationMessages(['required' => 'The Position name field is required']),
                    Select::make('organization_id')
                        ->label(Terminology::organization())
                        ->options(fn () => Organization::query()->where('is_archived', false)->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->native(false)
                        ->validationMessages(['required' => "Please create a new or select an existing {$client}"]),
                    TextInput::make('reference')
                        ->label('Reference')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated on save'),
                    TextInput::make('headcount')
                        ->label('Headcount')
                        ->numeric()
                        ->minValue(1)
                        ->default(1)
                        ->required(),
                    Select::make('status')
                        ->options(JobStatus::options())
                        ->default('active')
                        ->required()
                        ->native(false),
                    Toggle::make('is_published')->label('Publish to career page')
                        ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('jobs.publish')),
                ]),
            Section::make('Details')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    Select::make('contract_type')
                        ->label('Contract details')
                        ->options(Options::contractTypes())
                        ->native(false),
                    TextInput::make('experience_level')->label('Experience level')->maxLength(50),
                    Select::make('industry_id')
                        ->label('Industry')
                        ->options(fn () => Industry::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->native(false),
                    Toggle::make('is_remote')->label('Remote'),
                    TextInput::make('location')->label('Location')->maxLength(255)->datalist(fn (): array => LocationSuggestions::all()),
                    TextInput::make('office_address')->label('Office address')->maxLength(500),
                ]),
            Section::make('Compensation')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                ->schema([
                    ...self::salaryRange(),
                    Select::make('currency')->label('Currency')->options(Options::currencies())->default(fn (): string => DisplayPreferences::currency())->native(false),
                    Select::make('salary_frequency')->label('Frequency')->options(Options::salaryFrequencies())->default('monthly')->native(false),
                ]),
            Section::make('Dates')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    DatePicker::make('open_date')->label('Open date')->default(fn () => today()),
                    DatePicker::make('expected_close_date')->label('Expected close date'),
                    DatePicker::make('close_date')
                        ->label('Close date')
                        ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $open = $get('open_date');
                            if ($open && $value && $value < $open) {
                                $fail('The Close date field must be a date after or equal to '.$open.'.');
                            }
                        }),
                ]),
            Section::make('Content')
                ->columnSpanFull()
                ->schema([
                    RichEditor::make('description')->label('Description'),
                    RichEditor::make('requirements')->label('Requirements'),
                    RichEditor::make('package_details')->label('Package details'),
                ]),
            Section::make('Ownership and team')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Select::make('owner_id')
                        ->label('Owner')
                        ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                        ->default(fn () => auth()->id())
                        ->required()
                        ->native(false),
                    Select::make('team')
                        ->label('Job team')
                        ->multiple()
                        ->relationship('team', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn (User $record) => $record->displayName())
                        ->preload()
                        ->searchable(),
                ]),
        ], CustomFields::section('job')));
    }

    /** @return array<int, TextInput> Minimum and maximum, each checked against the other. */
    public static function salaryRange(): array
    {
        return [
            TextInput::make('min_salary')
                ->label('Minimum salary')
                ->numeric()
                ->minValue(0)
                ->live(onBlur: true)
                ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                    $max = $get('max_salary');
                    if (is_numeric($value) && is_numeric($max) && (float) $value > (float) $max) {
                        $fail('The Minimum salary field must be '.$max.' or less');
                    }
                }),
            TextInput::make('max_salary')
                ->label('Maximum salary')
                ->numeric()
                ->minValue(0)
                ->live(onBlur: true)
                ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                    $min = $get('min_salary');
                    if (is_numeric($value) && is_numeric($min) && (float) $value < (float) $min) {
                        $fail('The Maximum salary field must be '.$min.' or more');
                    }
                }),
        ];
    }

    /** The short popup form: two required fields, the rest under Advanced options. */
    public static function quickCreate(): array
    {
        $client = Str::lower(Terminology::organization());
        $users = fn (): array => User::query()->where('account_id', auth()->user()->account_id)->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()])->all();

        return [
            TextInput::make('position_name')
                ->label('Position name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The position name field is required']),
            Select::make('organization_id')
                ->label(Terminology::organization())
                ->options(fn () => Organization::query()->where('is_archived', false)->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->native(false)
                ->createOptionForm(OrganizationForm::quickCreate())
                ->createOptionUsing(fn (array $data): int => OrganizationForm::createFromQuick($data)->getKey())
                ->validationMessages(['required' => "Please create a new or select an existing {$client}"]),
            Select::make('team')
                ->label('Job team')
                ->multiple()
                ->options($users)
                ->native(false),
            Section::make('Advanced options')
                ->collapsed()
                ->compact()
                ->columns(2)
                ->schema([
                    Select::make('pipeline_id')
                        ->label('Job pipeline')
                        ->options(fn () => JobPipeline::query()->pluck('name', 'id'))
                        ->default(fn () => JobPipeline::default()?->id)
                        ->required()
                        ->native(false)
                        ->columnSpanFull(),
                    TextInput::make('location')->label('Location')->maxLength(255)->datalist(fn (): array => LocationSuggestions::all()),
                    Toggle::make('is_remote')->label('Remote')->inline(false),
                    TextInput::make('headcount')->numeric()->integer()->minValue(1)->default(1)->required(),
                    Select::make('contract_type')->label('Contract details')->options(Options::contractTypes())->default('full_time')->native(false),
                    ...self::salaryRange(),
                    Select::make('currency')->options(Options::currencies())->default('USD')->native(false),
                    Select::make('salary_frequency')->label('Frequency')->options(Options::salaryFrequencies())->default('monthly')->native(false),
                    RichEditor::make('description')->columnSpanFull(),
                ]),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function createFromQuick(array $data): Job
    {
        $team = User::query()->where('account_id', auth()->user()->account_id)->whereKey($data['team'] ?? [])->pluck('id');
        unset($data['team']);

        $job = Job::query()->create(self::mutate($data + [
            'owner_id' => auth()->id(),
            'status' => JobStatus::Active,
            'open_date' => today(),
        ]));
        $job->team()->sync($team->push($job->owner_id)->filter()->unique()->values());

        return $job;
    }

    public static function mutate(array $data, ?Job $record = null): array
    {
        $data['account_id'] ??= auth()->user()->account_id;
        $data['created_by'] ??= auth()->id();

        if (blank($data['pipeline_id'] ?? null)) {
            $data['pipeline_id'] = JobPipeline::default()?->id;
        }

        return $data;
    }
}
