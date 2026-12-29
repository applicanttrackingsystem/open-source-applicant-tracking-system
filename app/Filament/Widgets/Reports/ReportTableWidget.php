<?php

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Concerns\ResolvesReportData;
use App\Support\Terminology;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class ReportTableWidget extends TableWidget
{
    use InteractsWithPageFilters, ResolvesReportData;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading($this->slug !== '' ? 'Details' : match ($this->report) {
                'candidates' => 'Recently created candidates',
                'hiring-performance' => 'Candidates per stage',
                'jobs' => 'Open jobs by age',
                'leaderboard' => 'Team leaderboard',
                'sales' => Terminology::text(':Placements per :client'),
                default => 'Details',
            })
            ->records(fn (): array => $this->rows())
            ->columns($this->columns())
            ->paginated(false);
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    protected function rows(): array
    {
        if ($this->slug !== '') {
            $table = $this->catalogResult()['table'];
            $keys = array_keys($table['columns']);

            return collect($table['rows'])->map(fn (array $row) => collect($keys)->mapWithKeys(fn ($key, int $i) => ["c{$i}" => $row[$key] ?? 0])->all())->all();
        }

        $data = $this->reportData();

        return match ($this->report) {
            'candidates' => $data['rows']->map(fn ($c) => [
                'name' => $c->full_name,
                'source' => $c->source ?: 'Unknown',
                'position' => $c->current_position ?? '—',
                'created' => $c->created_at?->toDateString(),
            ])->all(),
            'hiring-performance' => collect($data['stages'])->map(fn ($count, $stage) => ['stage' => $stage, 'count' => $count])->values()->all(),
            'jobs' => $data['aging']->map(fn ($j) => [
                'job' => $j->position_name,
                'client' => $j->organization?->name ?? '—',
                'status' => $j->status?->label(),
                'opened' => ($j->open_date ?? $j->created_at)?->toDateString(),
                'age' => (int) ($j->open_date ?? $j->created_at)?->diffInDays(now()),
            ])->values()->all(),
            'leaderboard', 'sales' => collect($data['rows'])->values()->all(),
            default => [],
        };
    }

    /**
     * @return array<TextColumn>
     */
    protected function columns(): array
    {
        if ($this->slug !== '') {
            return collect($this->catalogResult()['table']['columns'])
                ->values()
                ->map(fn (string $label, int $i) => TextColumn::make("c{$i}")->label($label)->weight($i === 0 ? 'bold' : null))
                ->all();
        }

        return match ($this->report) {
            'candidates' => [TextColumn::make('name')->weight('bold'), TextColumn::make('source')->badge(), TextColumn::make('position'), TextColumn::make('created')->label('Added')],
            'hiring-performance' => [TextColumn::make('stage')->weight('bold'), TextColumn::make('count')->label('Candidates')],
            'jobs' => [TextColumn::make('job')->weight('bold'), TextColumn::make('client')->label(Terminology::organization()), TextColumn::make('status')->badge(), TextColumn::make('opened')->label('Open date'), TextColumn::make('age')->label('Age (days)')],
            'leaderboard' => [TextColumn::make('user')->label('User')->weight('bold'), TextColumn::make('candidates')->label('Candidates added'), TextColumn::make('matches')->label('Matches added'), TextColumn::make('interviews'), TextColumn::make('placements')->label(Terminology::placements())],
            'sales' => [TextColumn::make('client')->label(Terminology::organization())->weight('bold'), TextColumn::make('jobs'), TextColumn::make('placements')->label(Terminology::placements()), TextColumn::make('salary_value')->label(Terminology::text('Annual salary :placed'))->numeric()],
            default => [],
        };
    }
}
