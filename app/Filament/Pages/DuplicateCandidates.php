<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Services\CandidateMerge;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DuplicateCandidates extends Page implements HasTable
{
    use InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Duplicate candidates';

    protected static ?string $slug = 'duplicate-candidates';

    /** @var array<int, array{reason: string, ids: array<int, int>}>|null */
    private ?array $found = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('candidates.delete');
    }

    private function found(): array
    {
        return $this->found ??= app(CandidateMerge::class)->duplicates();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('Records that share an email, phone number or name. Two people can share a name, so check before merging.'),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Candidate::query()->whereKey(array_keys($this->found())))
            ->defaultSort('full_name')
            ->columns([
                TextColumn::make('full_name')->label('Candidate')->weight('bold')->searchable()->url(fn (Candidate $record) => CandidateResource::getUrl('view', ['record' => $record])),
                TextColumn::make('email')->searchable()->placeholder('—'),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('reason')->label('Matches on')->badge()->state(fn (Candidate $record): string => $this->found()[$record->id]['reason'] ?? ''),
                TextColumn::make('created_at')->label('Added')->date(),
            ])
            ->recordActions([
                Action::make('merge')
                    ->label('Merge into this one')
                    ->icon('heroicon-o-arrows-pointing-in')
                    ->modalHeading(fn (Candidate $record): string => 'Keep '.$record->full_name)
                    ->modalDescription('Jobs, notes, files and history move to this record, and its empty fields are filled. The other record is archived. This cannot be undone automatically.')
                    ->schema(fn (Candidate $record): array => [
                        Select::make('other')->label('Record to merge in')->required()
                            ->options(Candidate::query()->whereKey($this->found()[$record->id]['ids'] ?? [])->get()->mapWithKeys(fn (Candidate $c) => [$c->id => $c->full_name.' — '.($c->email ?? $c->phone ?? 'no contact').' ('.$c->reference.')'])),
                    ])
                    ->action(function (Candidate $record, array $data): void {
                        abort_unless(in_array((int) $data['other'], $this->found()[$record->id]['ids'] ?? [], true), 403);
                        app(CandidateMerge::class)->merge($record, Candidate::query()->findOrFail($data['other']));
                        $this->found = null;
                        Notification::make()->title('Records merged')->success()->send();
                    }),
            ])
            ->emptyStateHeading('No duplicates found');
    }
}
