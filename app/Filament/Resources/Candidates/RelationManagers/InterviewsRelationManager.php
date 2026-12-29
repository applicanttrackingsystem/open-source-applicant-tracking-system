<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Resources\RelationManagers\ActivitiesRelationManager;
use Filament\Tables\Table;

class InterviewsRelationManager extends ActivitiesRelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Interviews';

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->modifyQueryUsing(fn ($query) => $query->where('type', 'interview'));
    }
}
