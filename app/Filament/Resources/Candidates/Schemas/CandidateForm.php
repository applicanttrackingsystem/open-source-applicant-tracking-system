<?php

namespace App\Filament\Resources\Candidates\Schemas;

use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Industry;
use App\Models\Skill;
use App\Models\User;
use App\Support\CustomFields;
use App\Support\Options;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CandidateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(array_merge([
            Section::make('Basic information')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    FileUpload::make('photo_path')
                        ->label('Photo')
                        ->image()->acceptedFileTypes(Attachment::PICTURES)
                        ->avatar()
                        ->disk(Attachment::DISK)
                        ->visibility('private')
                        ->directory('candidates')
                        ->maxSize(2048),
                    TextInput::make('full_name')
                        ->label('Full name')
                        ->required()
                        ->maxLength(255)
                        ->validationMessages([
                            'required' => 'The Full name field is required',
                            'max' => 'The Full name field may not be greater than 255 characters',
                        ]),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->maxLength(254)
                        ->validationMessages(['email' => 'The Email field must be a valid email']),
                    Select::make('phone_country')
                        ->label('Phone country')
                        ->options(Options::phoneCountries())
                        ->searchable()
                        ->native(false)
                        ->placeholder('None'),
                    TextInput::make('phone')
                        ->label('Phone')
                        ->tel()
                        ->maxLength(30)
                        ->rule('regex:/^[0-9+()\\-\\s.]{6,30}$/')
                        ->validationMessages(['regex' => 'Enter the valid phone number']),
                    Select::make('gender')
                        ->options(Options::genderOptions())
                        ->placeholder('None')
                        ->native(false),
                    DatePicker::make('birthdate')
                        ->label('Birthdate')
                        ->maxDate(now()->subDay()),
                    TextInput::make('location')->label('Location')->maxLength(255),
                    TextInput::make('address')->label('Address')->maxLength(500),
                    TagsInput::make('nationalities')->label('Nationalities')->placeholder('Add nationality'),
                    TagsInput::make('languages')->label('Languages')->placeholder('Add language'),
                ]),
            Section::make('Current employment')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    TextInput::make('current_company')->label('Current company')->maxLength(255),
                    TextInput::make('current_position')->label('Current position')->maxLength(255),
                    TextInput::make('current_department')->label('Current department')->maxLength(255),
                    Select::make('industry_id')
                        ->label('Industry')
                        ->options(fn () => Industry::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->native(false),
                    Select::make('years_of_experience')
                        ->label('Years of experience')
                        ->options(Options::yearsOfExperience())
                        ->native(false),
                    Select::make('notice_period')
                        ->label('Notice period')
                        ->options(Options::noticePeriods())
                        ->native(false),
                ]),
            Section::make('Salary and expectations')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    TextInput::make('current_salary')
                        ->label('Current salary')
                        ->numeric()
                        ->minValue(0),
                    Select::make('current_salary_currency')->label('Currency')->options(Options::currencies())->default('USD')->native(false),
                    Select::make('current_salary_frequency')->label('Frequency')->options(Options::salaryFrequencies())->native(false),
                    Select::make('current_work_type')->label('Work type')->options(Options::workTypes())->native(false),
                    TextInput::make('expected_salary')
                        ->label('Expected salary')
                        ->numeric()
                        ->minValue(0),
                    Select::make('expected_salary_currency')->label('Currency')->options(Options::currencies())->default('USD')->native(false),
                    Select::make('expected_salary_frequency')->label('Frequency')->options(Options::salaryFrequencies())->native(false),
                    Select::make('expected_work_type')->label('Work type')->options(Options::workTypes())->native(false),
                ]),
            Section::make('Education summary')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    TextInput::make('diploma')->label('Diploma')->maxLength(150),
                    TextInput::make('university')->label('University')->maxLength(255),
                    DatePicker::make('graduation_date')->label('Graduation date'),
                ]),
            Section::make('Skills')
                ->columnSpanFull()
                ->schema([
                    Select::make('skills')
                        ->label('Skills')
                        ->multiple()
                        ->relationship('skills', 'name')
                        ->preload()
                        ->searchable()
                        ->createOptionForm([TextInput::make('name')->required()->maxLength(100)])
                        ->createOptionUsing(fn (array $data) => Skill::query()->create(['account_id' => auth()->user()->account_id, 'name' => $data['name']])->getKey()),
                ]),
            Section::make('Sources and attribution')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema([
                    Select::make('source')
                        ->label('Source')
                        ->options(Options::sources())
                        ->default('Sourced via Form')
                        ->native(false),
                    TextInput::make('detailed_source')->label('Detailed source')->maxLength(255),
                    TextInput::make('medium')->label('Medium')->maxLength(100),
                    TextInput::make('referrer_name')->label('Referrer')->maxLength(255),
                    TextInput::make('vendor_name')->label('Vendor')->maxLength(255),
                    TextInput::make('reference_name')->label('Reference')->maxLength(255),
                    TextInput::make('skype')->label('Skype')->maxLength(100),
                    TextInput::make('other_contact')->label('Other contact')->maxLength(255),
                    Toggle::make('is_internal')->label('Internal candidate'),
                ]),
            Section::make('Consent')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Select::make('gdpr_consent')->label('GDPR consent')->options(Options::gdprConsents())->default('pending')->native(false),
                    Select::make('email_consent')->label('Email consent')->options(Options::consents())->default('pending')->native(false),
                ]),
            Section::make('Description and ownership')
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Textarea::make('description')->label('Description')->rows(4),
                    Select::make('owner_id')
                        ->label('Owner')
                        ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                        ->default(fn () => auth()->id())
                        ->required()
                        ->native(false),
                ]),
        ], CustomFields::section('candidate')));
    }

    public static function mutate(array $data, ?Candidate $record = null): array
    {
        $data['account_id'] ??= auth()->user()->account_id;
        $data['created_by'] ??= auth()->id();
        $data['updated_by'] = auth()->id();

        if (blank($data['source'] ?? null)) {
            $data['source'] = 'Sourced via Form';
        }

        return $data;
    }
}
