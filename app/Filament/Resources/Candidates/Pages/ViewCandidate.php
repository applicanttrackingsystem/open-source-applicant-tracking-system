<?php

namespace App\Filament\Resources\Candidates\Pages;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Schemas\CandidateInfolist;
use App\Models\Job;
use App\Services\MatchService;
use App\Services\ResumeBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View as ViewComponent;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class ViewCandidate extends ViewRecord
{
    protected static string $resource = CandidateResource::class;

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function headerInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getRecord())
            ->components([CandidateInfolist::profileHeader()]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('headerInfolist'),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getTabComponents(): array
    {
        return array_filter([
            '' => $this->getContentTabComponent()
                ->label('Summary')
                ->icon('heroicon-o-user'),
            3 => $this->getRelationManagerTabComponent(3)?->label('Resume')->icon('heroicon-o-document-text'),
            6 => $this->getRelationManagerTabComponent(6)?->label('Inbox')->icon('heroicon-o-envelope'),
            15 => $this->getRecord()->smsMessages()->exists() ? $this->getRelationManagerTabComponent(15)?->label('SMS')->icon('heroicon-o-chat-bubble-left-right') : null,
            4 => $this->getRelationManagerTabComponent(4)?->label('Social')->icon('heroicon-o-share'),
            5 => $this->getRelationManagerTabComponent(5)
                ?->label('Jobs')
                ->icon('heroicon-o-briefcase')
                ->badge($this->getRecord()->matches()->count())
                ->badgeColor('info'),
            'recommendation' => Tab::make('Recommendation')
                ->icon('heroicon-o-information-circle')
                ->schema([
                    Section::make()
                        ->schema([
                            ViewComponent::make('filament.resources.candidates.recommendations')
                                ->viewData(fn (): array => ['candidate' => $this->getRecord()]),
                            Actions::make([
                                Action::make('recommendAddToJob')->authorize(fn (): bool => (bool) auth()->user()?->hasPermission('matches.create'))
                                    ->label('Match to a job')
                                    ->icon('heroicon-o-plus')
                                    ->form([
                                        Select::make('job_id')
                                            ->label('Job')
                                            ->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))
                                            ->searchable()
                                            ->required(),
                                    ])
                                    ->action(fn (array $data) => app(MatchService::class)->addToJob(
                                        $this->getRecord()->id,
                                        Job::query()->findOrFail($data['job_id']),
                                    )),
                            ])->alignment(Alignment::Center),
                        ]),
                ]),
            7 => $this->getRelationManagerTabComponent(7)?->label('Activities')->icon('heroicon-o-clock'),
            8 => $this->getRelationManagerTabComponent(8)?->label('Notes')->icon('heroicon-o-pencil-square'),
            12 => $this->getRelationManagerTabComponent(12)?->label('Interview')->icon('heroicon-o-chat-bubble-left-right'),
            13 => $this->getRelationManagerTabComponent(13)?->label('Attachments')->icon('heroicon-o-paper-clip'),
            14 => $this->getRelationManagerTabComponent(14)?->label('History')->icon('heroicon-o-clock'),
        ], fn ($tab): bool => $tab instanceof Tab);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resume')
                ->label('Resume')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->modalHeading('Resume preview')
                ->modalWidth('3xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->schema([
                    Select::make('version')
                        ->options(ResumeBuilder::VERSIONS)
                        ->default('original')
                        ->native(false)
                        ->live(),
                    ViewComponent::make('filament.candidates.resume-preview'),
                ]),
            Action::make('resumePdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Download resume as PDF')
                ->modalSubmitActionLabel('Download')
                ->schema([
                    Select::make('version')
                        ->options(ResumeBuilder::VERSIONS)
                        ->default('original')
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $resume = app(ResumeBuilder::class)->build($this->getRecord(), $data['version']);
                    $pdf = Pdf::loadView('pdf.resume', $resume);

                    return response()->streamDownload(fn () => print ($pdf->output()), Str::slug($this->getRecord()->full_name).'-resume.pdf');
                }),
        ];
    }
}
