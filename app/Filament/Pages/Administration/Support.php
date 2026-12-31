<?php

namespace App\Filament\Pages\Administration;

use App\Filament\Pages\Administration;
use App\Filament\Resources\Administration\ApiTokens\ApiTokensResource;
use App\Filament\Support\AdministrationOnly;
use App\Services\SystemHealth;
use App\Support\Terminology;
use Composer\InstalledVersions;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class Support extends Page
{
    use AdministrationOnly;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Support';

    protected static ?string $slug = 'administration/support';

    private const GUIDES = [
        'Bring in your data' => ['Administration > Data import.', 'Download the template for :clients, jobs, contacts or candidates, fill it in and upload it.', 'Import :clients first, then jobs and contacts, so they find each other by name.'],
        'Publish a job' => ['Administration > Career page: switch it on and choose an address.', 'On the job, set the status to Active and switch on "Publish to career page".', 'Administration > Job boards gives you the address to hand to each board.'],
        'Move a candidate through a job' => ['Open the job and choose Add Candidate.', 'Drag the card on the board, or change the stage from the row menu.', 'Reaching a stage that counts as :placed creates the :placement.'],
        'Send email' => ['Administration > Mail server: enter your mail server and send a test.', 'Then use Inbox, or select candidates in the list and choose Send email.'],
        'Give colleagues access' => ['Administration > Users: create the person and choose a role.', 'Administration > Roles decides what each role may do.', 'A :client that is not Public is seen only by its owner, its team and admins.'],
        'Let AI help' => ['Administration > AI settings: choose a provider and test it.', 'Then open Copilot, or use Ask AI on a candidate.'],
    ];

    public function getBreadcrumbs(): array
    {
        return [Administration::getUrl() => 'Administration', 'Support'];
    }

    protected function getHeaderActions(): array
    {
        $address = auth()->user()->account->setting('support.email');
        $project = config('app.contact_email');

        return [
            Action::make('integration')->label('Ask for an integration')->icon('heroicon-o-puzzle-piece')->color('gray')->visible(filled($project))
                ->url('mailto:'.$project.'?'.http_build_query(['subject' => 'Integration request — '.config('app.name')], '', '&', PHP_QUERY_RFC3986)),
            Action::make('report')->label('Report a problem')->icon('heroicon-o-envelope')->visible(filled($address))
                ->url('mailto:'.$address.'?'.http_build_query(['subject' => 'Problem in '.config('app.name'), 'body' => "What happened:\n\n\nWhat I expected:\n\n\n---\n".collect($this->system())->map(fn ($value, $label) => "{$label}: {$value}")->implode("\n")], '', '&', PHP_QUERY_RFC3986)),
            Action::make('contact')->label('Support contact')->icon('heroicon-o-lifebuoy')->color('gray')
                ->modalDescription('Who should people write to when something is wrong? For example your IT person.')
                ->fillForm(['email' => $address])
                ->schema([TextInput::make('email')->email()->maxLength(254)])
                ->action(function (array $data): void {
                    $account = auth()->user()->account;
                    $settings = $account->settings ?? [];
                    data_set($settings, 'support.email', $data['email']);
                    $account->update(['settings' => $settings]);
                    Notification::make()->title('Support contact saved')->success()->send();
                    $this->redirect(self::getUrl());
                }),
        ];
    }

    /** @return array<string, ?string> */
    private function system(): array
    {
        return [
            'Application' => config('app.name'),
            'Environment' => config('app.env'),
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'Filament' => InstalledVersions::getPrettyVersion('filament/filament'),
            'Database' => DB::connection()->getDriverName(),
            'Time zone' => config('app.timezone'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $line = fn (string $label, ?string $value): TextEntry => TextEntry::make(str($label)->slug('_')->toString())->label($label)->state($value);

        return $schema->components([
            Section::make('Guides')->icon('heroicon-o-book-open')->schema([
                Grid::make(['default' => 1, 'md' => 2])->schema(collect(self::GUIDES)->map(fn (array $steps, string $title) => Section::make(Terminology::text($title))->collapsed()->compact()
                    ->schema(collect($steps)->map(fn (string $step, int $index) => Text::make(($index + 1).'. '.Terminology::text($step)))->all()))->values()->all()),
                ...(ApiTokensResource::canAccess() ? [Actions::make([Action::make('api')->label('API documentation')->link()->url(ApiTokensResource::getUrl())])] : []),
            ]),
            ...(filled(config('app.contact_email')) ? [
                Section::make('Open ATS project')->icon('heroicon-o-puzzle-piece')
                    ->description('Open ATS is open source. Want an integration with your system, or need a hand? Write to the maintainers.')
                    ->schema([
                        Actions::make([
                            Action::make('project_email')->label(config('app.contact_email'))->icon('heroicon-o-envelope')->link()
                                ->url('mailto:'.config('app.contact_email').'?'.http_build_query(['subject' => 'Integration request — '.config('app.name')], '', '&', PHP_QUERY_RFC3986)),
                        ]),
                    ]),
            ] : []),
            Section::make('Status')->icon('heroicon-o-signal')->description('Checked just now.')->inlineLabel()->schema(
                collect(SystemHealth::checks())->map(fn (array $check, string $label) => $line($label, $check['text'])->badge()->color($check['ok'] ? 'success' : 'warning'))->values()->all()
            ),
            Section::make('System information')->icon('heroicon-o-information-circle')->description('Include these details when you report a problem.')->inlineLabel()->collapsed()
                ->schema(collect($this->system())->map(fn (?string $value, string $label) => $line("{$label} ", $value))->values()->all()),
        ]);
    }
}
