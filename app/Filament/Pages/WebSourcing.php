<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Candidates\Actions\AddFromLink;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Finds public profiles through an ordinary search engine. We hold no outside
 * database: this only writes the search, and the person opens it themself.
 */
class WebSourcing extends Page implements HasForms
{
    use InteractsWithForms;

    public const SITES = [
        'linkedin' => ['LinkedIn', 'site:linkedin.com/in'],
        'github' => ['GitHub', 'site:github.com -inurl:issues -inurl:topics'],
        'stackoverflow' => ['Stack Overflow', 'site:stackoverflow.com/users'],
        'behance' => ['Behance', 'site:behance.net'],
        'dribbble' => ['Dribbble', 'site:dribbble.com'],
        'resumes' => ['Resumes on the web', '(filetype:pdf OR filetype:doc) (resume OR cv)'],
    ];

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Sourcing Hub';

    protected static ?string $slug = 'sourcing/web';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('sourcing') && (bool) auth()->user()?->hasPermission('candidates.view');
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [...SourcingHub::switch('web'), AddFromLink::make()];
    }

    public function mount(): void
    {
        $this->form->fill(['titles' => [], 'skills' => [], 'without' => [], 'sites' => ['linkedin', 'github']]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->live()->components([
            Section::make('Who are you looking for?')->schema([
                TagsInput::make('titles')->label('Job titles')->placeholder('Any of these, press Enter')->nestedRecursiveRules(['max:80']),
                TagsInput::make('skills')->placeholder('All of these, press Enter')->nestedRecursiveRules(['max:80']),
                TextInput::make('location')->maxLength(80)->live(onBlur: true),
                TextInput::make('company')->label('Company')->maxLength(80)->live(onBlur: true),
                TagsInput::make('without')->label('Leave out')->placeholder('For example: recruiter')->nestedRecursiveRules(['max:80']),
                CheckboxList::make('sites')->label('Look on')->options(array_map(fn ($site) => $site[0], self::SITES))->columns(2),
            ]),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function search(array $data): string
    {
        $quote = fn (string $word): string => '"'.trim(str_replace('"', '', $word)).'"';
        $titles = array_map($quote, array_filter($data['titles'] ?? [], 'filled'));

        return implode(' ', array_filter([
            count($titles) > 1 ? '('.implode(' OR ', $titles).')' : ($titles[0] ?? null),
            ...array_map($quote, array_filter($data['skills'] ?? [], 'filled')),
            filled($data['location'] ?? null) ? $quote($data['location']) : null,
            filled($data['company'] ?? null) ? $quote($data['company']) : null,
            ...array_map(fn (string $word): string => '-'.$quote($word), array_filter($data['without'] ?? [], 'filled')),
        ]));
    }

    /** LinkedIn's own people search. It knows AND, OR and NOT, but not a minus sign. */
    public static function linkedin(array $data): string
    {
        $words = preg_replace('/(^| )-"/', '$1NOT "', self::search($data));

        return 'https://www.linkedin.com/search/results/people/?'.http_build_query(['keywords' => $words], '', '&', PHP_QUERY_RFC3986);
    }

    public function content(Schema $schema): Schema
    {
        $search = self::search($this->data ?? []);
        $sites = array_intersect_key(self::SITES, array_flip($this->data['sites'] ?? []));

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make()->contained(false)->schema([EmbeddedSchema::make('form')]),
                Section::make('Your searches')->columnSpan(['lg' => 2])
                    ->description('Each button opens a new tab. Your search words go to that site; nothing from your database does. When you find someone, copy the address of their profile and press Add from link.')
                    ->schema($search === '' || $sites === []
                        ? [TextEntry::make('empty')->hiddenLabel()->state('Enter a job title or skill and pick at least one place to look.')]
                        : collect($sites)->map(fn (array $site, string $key) => Section::make($site[0])->compact()->schema([
                            TextEntry::make("query_{$key}")->hiddenLabel()->state($site[1].' '.$search)->copyable()->fontFamily('mono'),
                            Actions::make([Action::make("open_{$key}")->label('Search '.$site[0])->icon('heroicon-o-arrow-top-right-on-square')
                                ->url('https://www.google.com/search?'.http_build_query(['q' => $site[1].' '.$search]), shouldOpenInNewTab: true),
                                ...($key === 'linkedin' ? [Action::make('open_linkedin_people')->label('Search inside LinkedIn')->color('gray')->icon('heroicon-o-arrow-top-right-on-square')
                                    ->tooltip('Uses your own LinkedIn sign-in')->url(self::linkedin($this->data ?? []), shouldOpenInNewTab: true)] : [])]),
                        ]))->values()->all()),
            ]),
        ]);
    }
}
