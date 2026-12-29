<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Filament\Resources\Organizations\Pages\ViewOrganization;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Organization;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RelationManagerAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
    }

    /**
     * @return array<string, array{class-string, class-string, class-string<Model>}>
     */
    public static function resources(): array
    {
        return [
            'candidate' => [CandidateResource::class, ViewCandidate::class, Candidate::class],
            'job' => [JobResource::class, ViewJob::class, Job::class],
            'organization' => [OrganizationResource::class, ViewOrganization::class, Organization::class],
        ];
    }

    #[DataProvider('resources')]
    public function test_every_relation_manager_renders(string $resource, string $page, string $model): void
    {
        $record = $model::query()->firstOrFail();
        $managers = collect($resource::getRelations())
            ->flatMap(fn ($relation) => $relation instanceof RelationGroup ? $relation->getManagers() : [$relation]);

        $this->assertNotEmpty($managers);

        foreach ($managers as $manager) {
            Livewire::test($manager, ['ownerRecord' => $record, 'pageClass' => $page])
                ->assertSuccessful();
        }
    }
}
