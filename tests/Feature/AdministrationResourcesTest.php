<?php

namespace Tests\Feature;

use App\Filament\Resources\Administration\EmailTemplates\Pages\ManageEmailTemplates;
use App\Filament\Resources\Administration\Pipelines\Pages\ManagePipelines;
use App\Filament\Resources\Administration\Roles\Pages\ManageRoles;
use App\Filament\Resources\Administration\Skills\Pages\ManageSkills;
use App\Filament\Resources\Administration\Tags\Pages\ManageTags;
use App\Filament\Resources\Administration\UserGroups\Pages\ManageUserGroups;
use App\Filament\Resources\Administration\Users\Pages\ManageUsers;
use App\Models\JobPipeline;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    public function test_user_can_be_created_with_a_role(): void
    {
        $role = auth()->user()->account->roles()->firstOrFail();

        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('create')->table(), [
                'first_name' => 'New',
                'last_name' => 'Recruiter',
                'email' => 'new.recruiter@example.com',
                'password' => 'secret-pass-1',
                'roles' => [$role->id],
                'is_active' => true,
            ])
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'new.recruiter@example.com')->firstOrFail();
        $this->assertSame('New Recruiter', $user->name);
        $this->assertTrue($user->roles->contains($role));
        $this->assertNotSame('secret-pass-1', $user->password);
    }

    public function test_group_tag_skill_role_and_template_can_be_created(): void
    {
        Livewire::test(ManageUserGroups::class)
            ->callAction(TestAction::make('create')->table(), ['name' => 'Sourcers'])
            ->assertHasNoFormErrors();
        Livewire::test(ManageTags::class)
            ->callAction(TestAction::make('create')->table(), ['name' => 'Priority', 'entity_type' => 'candidate'])
            ->assertHasNoFormErrors();
        Livewire::test(ManageSkills::class)
            ->callAction(TestAction::make('create')->table(), ['name' => 'Rust'])
            ->assertHasNoFormErrors();
        Livewire::test(ManageRoles::class)
            ->callAction(TestAction::make('create')->table(), ['name' => 'Coordinator'])
            ->assertHasNoFormErrors();
        Livewire::test(ManageEmailTemplates::class)
            ->callAction(TestAction::make('create')->table(), ['name' => 'Intro', 'subject' => 'Hello', 'body' => 'Hi there'])
            ->assertHasNoFormErrors();

        foreach ([['user_groups', 'Sourcers'], ['tags', 'Priority'], ['skills', 'Rust'], ['roles', 'Coordinator'], ['email_templates', 'Intro']] as [$table, $name]) {
            $this->assertDatabaseHas($table, ['name' => $name]);
        }
    }

    public function test_pipeline_can_be_created_with_stages(): void
    {
        Livewire::test(ManagePipelines::class)
            ->callAction(TestAction::make('create')->table(), [
                'name' => 'Fast track',
                'stages' => [
                    ['name' => 'Screen', 'key_stage' => 'none'],
                    ['name' => 'Hired', 'key_stage' => 'placed'],
                ],
            ])
            ->assertHasNoFormErrors();

        $pipeline = JobPipeline::query()->where('name', 'Fast track')->firstOrFail();
        $this->assertSame(['Screen', 'Hired'], $pipeline->stages->pluck('name')->all());
    }
}
