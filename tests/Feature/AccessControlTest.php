<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ExperiencesRelationManager;
use App\Filament\Resources\Matches\Pages\ListMatches;
use App\Filament\Resources\RelationManagers\NotesRelationManager;
use App\Models\Candidate;
use App\Models\JobMatch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function signInAs(?string $role): User
    {
        $user = User::query()->where('email', 'admin@openats.test')->firstOrFail()->replicate();
        $user->email = strtolower($role ?? 'nobody').'@openats.test';
        $user->save();

        if ($role) {
            $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());
        }

        $this->actingAs($user);

        return $user;
    }

    /* Rule: every Administration page, including ones added later, is closed to ordinary users. */
    public function test_administration_is_closed_to_ordinary_roles(): void
    {
        foreach ([null, 'Viewer', 'Recruiter', 'Manager'] as $role) {
            $this->flushSession();
            $this->signInAs($role);

            foreach (Route::getRoutes() as $route) {
                $uri = $route->uri();

                if (! str_starts_with($uri, 'administration') || str_contains($uri, '{') || ! in_array('GET', $route->methods())) {
                    continue;
                }

                // Managers look after the email templates.
                if ($role === 'Manager' && $uri === 'administration/email-templates') {
                    continue;
                }

                $this->assertNotSame(200, $this->get('/'.$uri)->getStatusCode(), ($role ?? 'No role')." can open /{$uri}");
            }
        }
    }

    public function test_a_viewer_can_look_at_matches_but_not_change_them(): void
    {
        $this->signInAs('Viewer');
        $match = JobMatch::query()->where('is_dropped', false)->firstOrFail();

        Livewire::test(ListMatches::class)
            ->assertTableActionHidden('move', $match)
            ->assertTableActionHidden('drop', $match)
            ->assertTableActionHidden('remove', $match)
            ->assertTableBulkActionHidden('remove');
    }

    public function test_someone_with_no_role_cannot_open_matches_or_sourcing(): void
    {
        $this->signInAs(null);

        $this->get('/matches')->assertForbidden();
        $this->get('/sourcing')->assertForbidden();
    }

    public function test_record_tabs_are_read_only_without_edit_permission(): void
    {
        $this->signInAs('Viewer');
        $candidate = Candidate::query()->firstOrFail();

        Livewire::test(NotesRelationManager::class, [
            'ownerRecord' => $candidate,
            'pageClass' => ViewCandidate::class,
        ])->assertTableActionHidden('createFromEmpty');

        Livewire::test(ExperiencesRelationManager::class, [
            'ownerRecord' => $candidate,
            'pageClass' => ViewCandidate::class,
        ])->assertTableActionHidden('create');
    }
}
