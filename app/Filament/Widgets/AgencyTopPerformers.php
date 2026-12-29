<?php

namespace App\Filament\Widgets;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Role;
use App\Models\User;
use App\Support\Terminology;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Hash;

class AgencyTopPerformers extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Top performers';

    protected int|string|array $columnSpan = 1;

    protected function getHeaderActions(): array
    {
        return [Action::make('createUser')->label('Create user')->icon('heroicon-o-user-plus')->form([
            TextInput::make('full_name')->required()->maxLength(225), TextInput::make('display_name')->required()->maxLength(225), TextInput::make('email')->email()->required()->maxLength(225), TextInput::make('password')->password()->required()->minLength(8), Select::make('role')->options(['Admin', 'Manager', 'Consultant', 'Recruiter'])->required()->native(false), TextInput::make('location')->maxLength(225),
        ])->action(function (array $data): void {
            $parts = preg_split('/\s+/', trim($data['full_name'])) ?: [];
            $user = User::query()->where('account_id', auth()->user()?->account_id)->create(['account_id' => auth()->user()->account_id, 'name' => $data['display_name'], 'first_name' => $parts[0] ?? $data['display_name'], 'last_name' => implode(' ', array_slice($parts, 1)), 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => true, 'preferences' => ['location' => $data['location'] ?? null]]);
            if ($role = Role::query()->where('account_id', auth()->user()->account_id)->where('name', $data['role'])->first()) {
                $user->roles()->sync([$role->id]);
            } Notification::make()->title('User created')->success()->send();
        })];
    }

    public function table(Table $table): Table
    {
        return $table->query(User::query()->where('account_id', auth()->user()->account_id))->columns([
            TextColumn::make('display_name')->label('Team member')->weight('bold'), TextColumn::make('id')->label(Terminology::text(':Placements'))->state(fn (User $record) => JobMatch::where('owner_id', $record->id)->whereHas('stage', fn ($q) => $q->where('key_stage', 'placed'))->count()), TextColumn::make('id')->label('Candidates')->state(fn (User $record) => Candidate::where('owner_id', $record->id)->count()), TextColumn::make('id')->label('Jobs')->state(fn (User $record) => Job::where('owner_id', $record->id)->count()),
        ])->paginated(false);
    }
}
