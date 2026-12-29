<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\Settings;
use App\Filament\Resources\Administration\ApiTokens\ApiTokensResource;
use App\Models\ApiToken;
use App\Services\AuditLogger;
use App\Support\FeatureFlags;
use App\Support\Terminology;
use Filament\Actions\DeleteAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class AiAssistants extends Page implements HasTable
{
    use InteractsWithTable;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'AI assistants (MCP)';

    protected static ?string $slug = 'settings/ai-assistants';

    public static function canAccess(): bool
    {
        return auth()->check() && FeatureFlags::enabled('open_api');
    }

    public function getBreadcrumbs(): array
    {
        return [Settings::getUrl() => 'Settings', 'AI assistants'];
    }

    public function content(Schema $schema): Schema
    {
        $command = 'claude mcp add --transport http open-ats '.route('mcp').' --header "Authorization: Bearer YOUR_KEY"';

        return $schema->components([
            Section::make('Connect an assistant')->icon('heroicon-o-cpu-chip')
                ->description(Terminology::text('Let an AI assistant look up your candidates, jobs, :clients and matches. It can only read. What it reads, including email addresses and phone numbers, goes to the company behind that assistant.'))
                ->schema([
                    TextEntry::make('address')->state(route('mcp'))->copyable()->fontFamily('mono'),
                    TextEntry::make('command')->label('For Claude Code')->state($command)->copyable()->fontFamily('mono')->helperText('Other assistants need the address and an "Authorization: Bearer" header. Assistants on the web can only reach a server that is on the internet.'),
                ]),
            Section::make('Your keys')->schema([EmbeddedTable::make()]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ApiToken::query()->where('user_id', auth()->id()))
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('last_used_at')->label('Last used')->since()->placeholder('Never'),
                TextColumn::make('expires_at')->label('Expires')->date()->placeholder('Never'),
            ])
            ->headerActions([ApiTokensResource::createAction(mayWrite: false)])
            ->recordActions([DeleteAction::make()->label('Revoke')->modalHeading('Revoke key')
                ->after(fn (ApiToken $record) => AuditLogger::write('API key revoked', auth()->user(), ['key' => $record->name]))])
            ->emptyStateHeading('No keys yet')
            ->paginated(false);
    }
}
