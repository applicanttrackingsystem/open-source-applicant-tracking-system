<?php

namespace App\Filament\Pages\Reports;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Support\FeatureFlags;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View as ViewComponent;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Custom report builder: pick an entity, columns, a date range and an optional
 * group-by, preview the rows live and export them to CSV.
 */
class ReportBuilder extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|\UnitEnum|null $navigationGroup = 'Setup & Insights';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Report Builder';

    protected static ?string $title = 'Report Builder';

    protected static ?string $slug = 'reports/builder';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return FeatureFlags::enabled('reports') && (bool) auth()->user()?->hasPermission('reports.view');
    }

    public function getBreadcrumbs(): array
    {
        return [ReportsHub::getUrl() => 'Reports', 'Report Builder'];
    }

    /** @return array<string, string> */
    public static function entities(): array
    {
        return ['candidates' => 'Candidates', 'jobs' => 'Jobs', 'matches' => 'Matches'];
    }

    /**
     * Columns available per entity: key => [label, resolver].
     *
     * @return array<string, array{0: string, 1: callable}>
     */
    public static function columnsFor(string $entity): array
    {
        return match ($entity) {
            'jobs' => [
                'position_name' => ['Position', fn (Job $r) => $r->position_name],
                'status' => ['Status', fn (Job $r) => $r->status?->value],
                'organization' => ['Client', fn (Job $r) => $r->organization?->name],
                'location' => ['Location', fn (Job $r) => $r->location],
                'headcount' => ['Headcount', fn (Job $r) => $r->headcount],
                'created_at' => ['Created', fn (Job $r) => $r->created_at?->toDateString()],
            ],
            'matches' => [
                'candidate' => ['Candidate', fn (JobMatch $r) => $r->candidate?->full_name],
                'job' => ['Job', fn (JobMatch $r) => $r->job?->position_name],
                'stage' => ['Stage', fn (JobMatch $r) => $r->stage?->name],
                'ai_score' => ['AI score', fn (JobMatch $r) => $r->ai_score],
                'created_at' => ['Created', fn (JobMatch $r) => $r->created_at?->toDateString()],
            ],
            default => [
                'full_name' => ['Name', fn (Candidate $r) => $r->full_name],
                'email' => ['Email', fn (Candidate $r) => $r->email],
                'phone' => ['Phone', fn (Candidate $r) => $r->phone],
                'location' => ['Location', fn (Candidate $r) => $r->location],
                'current_position' => ['Current position', fn (Candidate $r) => $r->current_position],
                'current_company' => ['Current company', fn (Candidate $r) => $r->current_company],
                'source' => ['Source', fn (Candidate $r) => $r->source],
                'created_at' => ['Created', fn (Candidate $r) => $r->created_at?->toDateString()],
            ],
        };
    }

    /** @return array<string, string> */
    public static function groupOptions(string $entity): array
    {
        return match ($entity) {
            'jobs' => ['status' => 'Status', 'organization' => 'Client'],
            'matches' => ['stage' => 'Stage'],
            default => ['source' => 'Source', 'location' => 'Location'],
        };
    }

    public function mount(): void
    {
        $this->form->fill([
            'entity' => 'candidates',
            'columns' => array_keys(static::columnsFor('candidates')),
            'from' => Carbon::now()->startOfYear()->toDateString(),
            'until' => Carbon::now()->toDateString(),
            'group_by' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Build your report')->columns(2)->schema([
                Select::make('entity')
                    ->label('Report on')
                    ->options(static::entities())
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set): void {
                        $set('columns', array_keys(static::columnsFor((string) $state)));
                        $set('group_by', null);
                    }),
                Select::make('group_by')
                    ->label('Group by (optional)')
                    ->options(fn (callable $get): array => static::groupOptions((string) $get('entity')))
                    ->placeholder('No grouping — list rows')
                    ->live(),
                DatePicker::make('from')->label('From')->native(false)->live(),
                DatePicker::make('until')->label('Until')->native(false)->live(),
                CheckboxList::make('columns')
                    ->label('Columns')
                    ->options(fn (callable $get): array => collect(static::columnsFor((string) $get('entity')))->map(fn (array $c) => $c[0])->all())
                    ->columns(3)
                    ->columnSpanFull()
                    ->live()
                    ->visible(fn (callable $get): bool => blank($get('group_by'))),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
            ViewComponent::make('filament.pages.reports.report-builder-table')
                ->viewData(fn (): array => $this->result()),
        ]);
    }

    /** Base, account-scoped query for the chosen entity. */
    protected function query(string $entity): Builder
    {
        return match ($entity) {
            'jobs' => Job::query()->with('organization'),
            'matches' => JobMatch::query()->with(['candidate', 'job', 'stage']),
            default => Candidate::query(),
        };
    }

    /**
     * Compute the report: either grouped counts or listed rows.
     *
     * @return array{entity: string, grouped: bool, group_label: ?string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function result(): array
    {
        $state = $this->form->getState();
        $entity = $state['entity'] ?? 'candidates';
        $from = $state['from'] ?? null;
        $until = $state['until'] ?? null;

        $query = $this->query($entity);
        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($until) {
            $query->whereDate('created_at', '<=', $until);
        }

        $defs = static::columnsFor($entity);
        $groupBy = $state['group_by'] ?? null;

        if (filled($groupBy)) {
            $resolver = $defs[$groupBy][1] ?? (static::columnsFor($entity)[$groupBy][1] ?? null);
            $groupResolver = $resolver ?? fn ($r) => data_get($r, $groupBy);
            $counts = [];
            foreach ($query->get() as $record) {
                $key = (string) ($groupResolver($record) ?? '—');
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            arsort($counts);
            $label = static::groupOptions($entity)[$groupBy] ?? ucfirst($groupBy);

            return [
                'entity' => $entity,
                'grouped' => true,
                'group_label' => $label,
                'headers' => [$label, 'Count'],
                'rows' => collect($counts)->map(fn (int $count, string $key) => [$key, $count])->values()->all(),
            ];
        }

        $selected = array_values(array_intersect((array) ($state['columns'] ?? []), array_keys($defs)));
        if ($selected === []) {
            $selected = array_keys($defs);
        }

        $rows = [];
        foreach ($query->latest('created_at')->limit(1000)->get() as $record) {
            $rows[] = array_map(fn (string $col) => $defs[$col][1]($record), $selected);
        }

        return [
            'entity' => $entity,
            'grouped' => false,
            'group_label' => null,
            'headers' => array_map(fn (string $col) => $defs[$col][0], $selected),
            'rows' => $rows,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        $result = $this->result();
        $filename = 'report-'.$result['entity'].'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($result): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $result['headers']);
            foreach ($result['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
