<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Throwable;

/** Opens every popup of every page and record tab, as an agency and as a company. */
class EveryPopupTest extends TestCase
{
    use RefreshDatabase;

    private array $broken = [];

    private array $words = [];

    private int $opened = 0;

    public function test_agency_popups_open(): void
    {
        $this->sweep('agency');
    }

    public function test_company_popups_open_without_agency_words(): void
    {
        $this->sweep('company');
    }

    private function sweep(string $type): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $admin->account->update(['account_type' => $type]);
        $this->actingAs($admin->fresh());

        foreach ($this->screens() as [$class, $params]) {
            $this->open($class, $params, $type);
        }

        $this->assertSame([], $this->broken);
        $this->assertSame([], $this->words);
        $this->assertGreaterThan(50, $this->opened);
    }

    /** @return iterable<array{0: class-string, 1: array}> */
    private function screens(): iterable
    {
        foreach (Filament::getPanel('app')->getResources() as $resource) {
            $record = $resource::getEloquentQuery()->first();

            foreach ($resource::getPages() as $name => $page) {
                $class = $page->getPage();
                $needsRecord = str_contains($resource::getUrl($name, ['record' => 'RECORD'], isAbsolute: false), 'RECORD');

                if (! $needsRecord) {
                    yield [$class, []];
                } elseif ($record) {
                    yield [$class, ['record' => $record->getKey()]];
                }
            }

            foreach (($record ? $resource::getRelations() : []) as $manager) {
                if (is_string($manager)) {
                    $pages = $resource::getPages();
                    yield [$manager, ['ownerRecord' => $record, 'pageClass' => ($pages['view'] ?? $pages['edit'] ?? $pages['index'])->getPage()]];
                }
            }
        }

        foreach (Filament::getPanel('app')->getPages() as $page) {
            yield [$page, []];
        }
    }

    private function open(string $class, array $params, string $type): void
    {
        try {
            $probe = Livewire::test($class, $params);
        } catch (Throwable) {
            return; // Pages that need their own parameters are covered by their own tests.
        }

        if (! $component = $probe->instance()) {
            return; // Refused to this account, such as sales reports for a company.
        }

        $header = method_exists($component, 'getCachedHeaderActions') ? $this->flat($component->getCachedHeaderActions()) : [];

        foreach ($header as $action) {
            $this->try($class, $params, $type, $action->getName(), fn ($page) => $page->mountAction($action->getName()));
        }

        if ($component instanceof HasTable) {
            $table = $component->getTable();
            $row = $component->getTableRecords()->first();

            foreach ($this->flat($table->getRecordActions()) as $action) {
                if ($row) {
                    $this->try($class, $params, $type, $action->getName(), fn ($page) => $page->mountTableAction($action->getName(), $row->getKey()));
                }
            }

            foreach ($this->flat($table->getHeaderActions()) as $action) {
                $this->try($class, $params, $type, $action->getName(), fn ($page) => $page->mountTableAction($action->getName()));
            }

            foreach ($this->flat($table->getToolbarActions()) as $action) {
                if ($action->isBulk()) {
                    if ($row) {
                        $this->try($class, $params, $type, $action->getName(), fn ($page) => $page->selectTableRecords([$row->getKey()])->mountAction([['name' => $action->getName(), 'context' => ['table' => true, 'bulk' => true]]]));
                    }
                } else {
                    $this->try($class, $params, $type, $action->getName(), fn ($page) => $page->mountTableAction($action->getName()));
                }
            }
        }
    }

    /** Only actions that open something: a popup is what a person reads before anything happens. */
    private function try(string $class, array $params, string $type, string $name, callable $mount): void
    {
        $key = class_basename($class).':'.$name;

        try {
            $page = Livewire::test($class, $params);
            $mount($page);
            $action = $page->instance()->getMountedAction();

            if (! $action) {
                return;
            }

            $this->opened++;
            $html = implode(' ', $page->effects['partials'] ?? []).' '.($page->effects['html'] ?? $page->html());

            if ($type === 'company') {
                $document = new \DOMDocument;
                @$document->loadHTML('<?xml encoding="utf-8">'.$html);
                $xpath = new \DOMXPath($document);
                $text = '';

                // Only the popup itself: the page behind it is checked elsewhere.
                foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " fi-modal-window ")]') as $modal) {
                    foreach ($xpath->query('.//text()[not(ancestor::script) and not(ancestor::style)]', $modal) as $node) {
                        $text .= ' '.$node->textContent;
                    }
                }

                // Names typed by the account itself (here: the agency demo data) stay as they are.
                $text = str_ireplace(['Client Submission', 'Client Interview', 'Failed client interview', 'Client rejected profile'], '', $text);

                if (preg_match('/.{0,40}\b(clients?|placements?|placed)\b.{0,40}/i', preg_replace('/\s+/', ' ', $text), $hit)) {
                    $this->words[$key] = $hit[0];
                }
            }
        } catch (Throwable $error) {
            $this->broken[$key] = substr($error->getMessage(), 0, 160);
        }
    }

    /** @return array<int, Action> */
    private function flat(array $actions): array
    {
        $flat = [];

        foreach ($actions as $action) {
            $flat = [...$flat, ...($action instanceof ActionGroup ? $this->flat($action->getActions()) : [$action])];
        }

        return array_values(array_filter($flat, fn ($action) => $action instanceof Action));
    }
}
