<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AgencyRecentActions extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Recent actions';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table->query(Candidate::query()->latest()->limit(10))->columns([TextColumn::make('full_name')->label('Candidates')->url(fn (Candidate $r) => CandidateResource::getUrl('view', ['record' => $r])), TextColumn::make('current_position')->label('Position'), TextColumn::make('created_at')->dateTime()->label('Added')])->paginated(false);
    }
}
