<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Support\AdministrationOnly;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Subscription;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

/** You host Open ATS yourself, so this keeps track of a plan; it never charges anyone. */
class SubscriptionDetails extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Subscription';

    protected static ?string $slug = 'administration/subscription';

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Subscription'];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')->label('Edit plan')->icon('heroicon-o-pencil-square')
                ->fillForm(fn (): array => Subscription::query()->first()?->only(['plan', 'seats', 'current_period_end']) ?? ['plan' => 'Self-hosted', 'seats' => 5])
                ->schema([
                    TextInput::make('plan')->required()->maxLength(50),
                    TextInput::make('seats')->numeric()->integer()->minValue(1)->maxValue(100000)->required(),
                    DatePicker::make('current_period_end')->label('Renews on')->helperText('Leave empty if it does not end.'),
                ])
                ->action(function (array $data): void {
                    $subscription = Subscription::query()->first() ?? new Subscription(['account_id' => auth()->user()->account_id, 'status' => 'active']);
                    $subscription->fill($data)->save();
                    Notification::make()->title('Plan saved')->success()->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $plan = Subscription::query()->first();
        $people = User::query()->where('account_id', auth()->user()->account_id)->where('is_active', true)->count();
        $over = $plan && $people > $plan->seats;
        $entry = fn (string $name, mixed $value): TextEntry => TextEntry::make($name)->state($value);

        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                Section::make('Current plan')->icon('heroicon-o-credit-card')->inlineLabel()
                    ->description('Open ATS is free software on your own server. This is your own record; no payment is taken.')
                    ->schema([
                        $entry('plan', $plan?->plan ?? 'Self-hosted')->badge(),
                        $entry('status', $plan?->status ?? 'active')->badge()->color('success'),
                        $entry('renews', $plan?->current_period_end)->label('Renews on')->date()->placeholder('Does not end'),
                    ]),
                Section::make('Use')->icon('heroicon-o-chart-bar')->inlineLabel()
                    ->description($over ? 'More people are active than your plan has seats.' : 'What this account holds now.')
                    ->schema([
                        $entry('seats', $people.' of '.($plan?->seats ?? '∞'))->label('Seats used')->badge()->color($over ? 'danger' : 'gray'),
                        $entry('jobs', Job::query()->where('is_archived', false)->count())->label('Jobs'),
                        $entry('candidates', Candidate::query()->count()),
                        $entry('files', Number::fileSize((int) Attachment::query()->where('account_id', auth()->user()->account_id)->sum('size_bytes'), 1))->label('Files'),
                    ]),
            ]),
        ]);
    }
}
