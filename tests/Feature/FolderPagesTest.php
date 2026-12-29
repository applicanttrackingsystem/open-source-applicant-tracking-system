<?php

namespace Tests\Feature;

use App\Filament\Resources\Folders\Pages\ListFolders;
use App\Filament\Resources\Folders\Pages\ViewFolder;
use App\Filament\Resources\Folders\RelationManagers\CandidatesRelationManager;
use App\Filament\Resources\Folders\RelationManagers\TeamRelationManager;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FolderPagesTest extends TestCase
{
    use RefreshDatabase;

    private Folder $folder;

    private Candidate $candidate;

    private User $admin;

    private User $recruiter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->recruiter = User::query()->create(['account_id' => $this->admin->account_id, 'name' => 'Rec', 'email' => 'rec@openats.test', 'password' => 'x-secret-x', 'is_active' => true]);
        $this->recruiter->roles()->attach(Role::query()->where('name', 'Recruiter')->value('id'));
        $this->actingAs($this->admin);

        $this->folder = Folder::query()->create(['name' => 'Shortlist', 'owner_id' => $this->admin->id, 'account_id' => $this->admin->account_id]);
        $this->candidate = Candidate::query()->create(['full_name' => 'Folder Person', 'owner_id' => $this->admin->id, 'created_by' => $this->admin->id]);
    }

    private function tab(string $class)
    {
        return Livewire::test($class, ['ownerRecord' => $this->folder, 'pageClass' => ViewFolder::class]);
    }

    public function test_folder_page_opens_with_owner_in_team(): void
    {
        $this->get('/folders/'.$this->folder->id)->assertSuccessful()->assertSee('Shortlist');
        $this->tab(TeamRelationManager::class)->assertCanSeeTableRecords([$this->admin]);
    }

    public function test_candidates_are_added_and_removed_without_being_deleted(): void
    {
        $this->tab(CandidatesRelationManager::class)
            ->callTableAction('addToThisFolder', data: ['candidate_ids' => [$this->candidate->id]])
            ->assertHasNoTableActionErrors()
            ->assertCanSeeTableRecords([$this->candidate])
            ->callTableAction('remove', $this->candidate);

        $this->assertFalse($this->folder->candidates()->exists());
        $this->assertNotNull($this->candidate->fresh());
    }

    public function test_header_menu_adds_candidates(): void
    {
        Livewire::test(ViewFolder::class, ['record' => $this->folder->id])
            ->callAction('addCandidates', ['candidate_ids' => [$this->candidate->id]])
            ->assertHasNoActionErrors();

        $this->assertSame(1, $this->folder->candidates()->count());
    }

    public function test_bulk_owner_tag_and_field_changes(): void
    {
        $this->folder->candidates()->attach($this->candidate);

        $this->tab(CandidatesRelationManager::class)
            ->callTableBulkAction('owner', [$this->candidate], data: ['owner_id' => $this->recruiter->id])
            ->callTableBulkAction('tag', [$this->candidate], data: ['tags' => ['Priority']])
            ->callTableBulkAction('updateField', [$this->candidate], data: ['field' => 'location', 'value' => 'Pune'])
            ->assertHasNoTableBulkActionErrors();

        $candidate = $this->candidate->fresh();
        $this->assertSame($this->recruiter->id, $candidate->owner_id);
        $this->assertSame(['Priority'], $candidate->tags->pluck('name')->all());
        $this->assertSame('Pune', $candidate->location);
    }

    /* Rule: a folder is private to its owner and team until shared; admins see all. */
    public function test_only_team_members_see_a_folder_until_shared(): void
    {
        $this->flushSession();
        $this->actingAs($this->recruiter);
        $this->get('/folders/'.$this->folder->id)->assertNotFound();
        Livewire::test(ListFolders::class)->assertCanNotSeeTableRecords([$this->folder]);

        $this->actingAs($this->admin);
        $this->tab(TeamRelationManager::class)->callTableAction('share', data: ['user_ids' => [$this->recruiter->id]])->assertHasNoTableActionErrors();

        $this->flushSession();
        $this->actingAs($this->recruiter);
        $this->get('/folders/'.$this->folder->id)->assertSuccessful();
        Livewire::test(ListFolders::class)->assertCanSeeTableRecords([$this->folder]);

        $this->actingAs($this->admin);
        $this->tab(TeamRelationManager::class)->callTableAction('removeMember', $this->recruiter);
        $this->assertFalse($this->folder->shares()->whereKey($this->recruiter->id)->exists());
    }
}
