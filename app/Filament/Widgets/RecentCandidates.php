<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentCandidates extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Recent candidates';

    public function table(Table $table): Table
    {
        return $table
            ->query(Candidate::query()->latest()->limit(8))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->weight('bold')
                    ->url(fn (Candidate $record) => CandidateResource::getUrl('view', ['record' => $record])),
                TextColumn::make('current_position')->label('Position')->limit(24),
                TextColumn::make('location')->limit(20),
                TextColumn::make('created_at')->dateTime()->label('Added'),
            ])
            ->paginated(false);
    }
}
