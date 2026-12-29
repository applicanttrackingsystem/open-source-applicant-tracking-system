<?php

namespace Tests\Feature;

use App\Filament\Career\CareerJob;
use App\Filament\Career\ReferCandidate;
use App\Filament\Pages\Administration\CareerPageSettings;
use App\Filament\Pages\Administration\JobBoards;
use App\Filament\Pages\Administration\SubscriptionDetails;
use App\Filament\Pages\Administration\Support;
use App\Filament\Pages\Settings\AiAssistants;
use App\Filament\Pages\WebSourcing;
use App\Filament\Resources\Administration\ApiTokens\Pages\ManageApiTokens;
use App\Filament\Resources\Administration\Automations\Pages\ManageAutomations;
use App\Filament\Resources\Administration\DataImports\Pages\ManageDataImports;
use App\Filament\Resources\Administration\OrganizationStages\Pages\ManageOrganizationStages;
use App\Filament\Resources\Administration\Webhooks\Pages\ManageWebhooks;
use App\Filament\Resources\JobRequisitions\Pages\ManageJobRequisitions;
use App\Filament\Resources\Referrals\Pages\ManageReferrals;
use App\Models\Activity;
use App\Models\ApiToken;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Automation;
use App\Models\Candidate;
use App\Models\CareerPage;
use App\Models\Contact;
use App\Models\DataImport;
use App\Models\HistoryLog;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\JobPublication;
use App\Models\JobRequisition;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\Referral;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Webhook;
use App\Services\DataImporter;
use App\Services\MatchService;
use App\Services\WebhookSender;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WorkspaceToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
        $this->feature('open_api', 'referrals');
    }

    private function feature(string ...$names): void
    {
        $account = $this->admin->account;
        $settings = $account->settings ?? [];
        foreach ($names as $name) {
            data_set($settings, "features.{$name}", true);
        }
        $account->update(['settings' => $settings]);
    }

    private function person(string $role): User
    {
        $user = $this->admin->replicate()->unsetRelations();
        $user->fill(['email' => strtolower($role).'@example.com', 'name' => $role, 'first_name' => $role, 'last_name' => 'Person'])->save();
        $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());

        return $user;
    }

    private function publishedJob(): Job
    {
        CareerPage::query()->updateOrCreate(['account_id' => $this->admin->account_id], ['is_enabled' => true, 'slug' => 'acme']);
        $job = Job::query()->firstOrFail();
        $job->update(['status' => 'active', 'is_published' => true, 'is_archived' => false, 'description' => '<p>Build things</p>']);

        return $job;
    }

    /** A client marked private or confidential must be hidden everywhere, not only in the client list. */
    public function test_restricted_clients_are_hidden_with_their_jobs_and_matches(): void
    {
        $match = JobMatch::query()->with('job.organization')->firstOrFail();
        $client = $match->job->organization;
        $recruiter = $this->person('Recruiter');

        $sees = function () use ($recruiter, $client, $match): array {
            $this->actingAs($recruiter->fresh());

            return [Organization::query()->whereKey($client->id)->exists(), Job::query()->whereKey($match->job_id)->exists(), JobMatch::query()->whereKey($match->id)->exists()];
        };

        $this->assertSame([true, true, true], $sees());

        $client->update(['visibility' => 'confidential']);
        $this->assertSame([false, false, false], $sees());
        $this->get("/clients/{$client->id}")->assertNotFound();
        $this->get("/jobs/{$match->job_id}")->assertNotFound();

        // On the job's team: the job, but still not the client.
        $match->job->team()->attach($recruiter);
        $this->assertSame([false, true, true], $sees());

        $client->team()->attach($recruiter);
        $this->assertSame([true, true, true], $sees());

        // Private leaves out the team as well.
        $client->update(['visibility' => 'private']);
        $this->assertFalse($sees()[0]);

        $this->actingAs($this->admin->fresh());
        $this->assertTrue(Organization::query()->whereKey($client->id)->exists());
    }

    public function test_an_approved_requisition_opens_a_job_once(): void
    {
        $asker = $this->person('Recruiter');
        $this->actingAs($asker);
        Livewire::test(ManageJobRequisitions::class)->callTableAction('create', data: [
            'position_name' => 'Night Nurse', 'organization_id' => Organization::query()->value('id'), 'headcount' => 2, 'currency' => 'INR', 'reason' => 'Ward is growing',
        ])->assertHasNoTableActionErrors();
        $request = JobRequisition::query()->sole();
        Livewire::test(ManageJobRequisitions::class)->assertTableActionHidden('approve', $request);
        $this->assertSame(1, $this->admin->notifications()->where('data', 'like', '%Night Nurse%')->count());

        $this->actingAs($this->admin);
        Livewire::test(ManageJobRequisitions::class)->callTableAction('approve', $request, ['note' => 'Go ahead']);
        $job = Job::query()->where('position_name', 'Night Nurse')->sole();
        $this->assertSame([$asker->id, 2, 'planning'], [$job->owner_id, $job->headcount, $job->status->value]);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertTrue($asker->notifications()->where('data', 'like', '%was approved%')->exists());
        Livewire::test(ManageJobRequisitions::class)->assertTableActionHidden('approve', $request->fresh())->assertTableActionHidden('edit', $request->fresh());
    }

    public function test_a_referral_reaches_the_job_and_credits_the_first_referrer(): void
    {
        RateLimiter::clear('career-apply:127.0.0.1');
        $job = $this->publishedJob();
        Auth::logout();

        $refer = function (string $from) use ($job): void {
            $page = Livewire::test(ReferCandidate::class, ['slug' => 'acme', 'job' => $job->id]);
            $page->set('data', [
                'referrer_name' => $from, 'referrer_email' => 'friend@example.com', 'full_name' => 'Asha Nair', 'email' => 'asha@example.com', 'message' => 'Great',
                'answer' => $page->get('first') + $page->get('second'), 'consent' => true, 'resume' => [],
            ])->call('apply')->assertHasNoErrors()->assertSet('sent', true);
        };
        $refer('First Friend');
        $refer('Second Friend');

        $this->actingAs($this->admin);
        $candidate = Candidate::query()->where('email', 'asha@example.com')->sole();
        $this->assertSame(['Referral', 'pending', 'First Friend'], [$candidate->source, $candidate->gdpr_consent, $candidate->referrer_name]);
        $this->assertSame('First Friend', Referral::query()->sole()->referrer_name);
        $this->assertTrue(JobMatch::query()->where('candidate_id', $candidate->id)->where('job_id', $job->id)->exists());
        Livewire::test(ManageReferrals::class)->assertCanSeeTableRecords(Referral::all())->assertSee('Asha Nair');

        $account = $this->admin->account->fresh();
        $account->update(['settings' => array_replace_recursive($account->settings, ['features' => ['referrals' => false]])]);
        $this->get("/careers/acme/{$job->id}/refer")->assertNotFound();
        $this->get("/careers/acme/{$job->id}")->assertOk()->assertDontSee('Refer someone');
    }

    public function test_career_design_and_form_choices_are_used(): void
    {
        $job = $this->publishedJob();
        Livewire::test(CareerPageSettings::class)
            ->set('data.theme.headline', 'Join our crew')->set('data.theme.color', '#7c2d12')->set('data.theme.phone_required', true)->set('data.theme.resume_required', false)
            ->call('save')->assertHasNoErrors();
        $this->assertSame('#7c2d12', CareerPage::query()->sole()->theme_json['color']);

        Auth::logout();
        $this->get('/careers/acme')->assertOk()->assertSee('Join our crew');
        $this->get("/careers/acme/{$job->id}")->assertOk()->assertSee('"@type":"JobPosting"', false);
        Livewire::test(CareerJob::class, ['slug' => 'acme', 'job' => $job->id])->call('apply')
            ->assertHasErrors(['data.phone'])->assertHasNoErrors(['data.resume']);
    }

    public function test_job_board_feeds_and_publishing_history(): void
    {
        $job = $this->publishedJob();
        $this->get('/careers/acme/feed.xml?board=jooble')->assertNotFound();
        Livewire::test(JobBoards::class)->set('data.jooble', true)->set('data.google_jobs', false)->call('save')->assertHasNoErrors()
            ->assertCanSeeTableRecords(JobPublication::query()->where('job_id', $job->id)->get());
        $this->get('/careers/acme/feed.xml?board=jooble')->assertOk()->assertSee($job->position_name);
        $this->get('/careers/acme/feed.xml')->assertOk();
        $this->get("/careers/acme/{$job->id}")->assertDontSee('JobPosting');

        $this->assertNull(JobPublication::query()->where('job_id', $job->id)->sole()->unpublished_at);
        $job->update(['is_published' => false]);
        $this->assertNotNull(JobPublication::query()->where('job_id', $job->id)->sole()->unpublished_at);
    }

    public function test_the_api_respects_keys_permissions_and_accounts(): void
    {
        $this->getJson('/api/v1/candidates')->assertUnauthorized();
        $this->getJson('/api/v1/candidates', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

        [, $reader] = ApiToken::issue($this->admin, 'Reader', false);
        [, $writer] = ApiToken::issue($this->admin, 'Writer', true);
        [, $expired] = ApiToken::issue($this->admin, 'Old', true, now()->subDay());
        [, $viewer] = ApiToken::issue($this->person('Viewer'), 'Viewer', true);
        $as = fn (string $key): array => ['Authorization' => "Bearer {$key}"];

        $this->getJson('/api/v1/candidates', $as($expired))->assertUnauthorized();
        $name = Candidate::query()->value('full_name');
        $this->getJson('/api/v1/candidates?search='.urlencode($name), $as($reader))->assertOk()->assertJsonPath('data.0.full_name', $name);
        $this->getJson('/api/v1/users', $as($reader))->assertNotFound();
        $this->postJson('/api/v1/candidates', ['full_name' => 'Nope'], $as($reader))->assertForbidden();
        $this->postJson('/api/v1/candidates', ['full_name' => 'Nope'], $as($viewer))->assertForbidden();
        $this->postJson('/api/v1/candidates', [], $as($writer))->assertUnprocessable();

        $id = $this->postJson('/api/v1/candidates', ['full_name' => 'Api Person', 'email' => 'api@example.com'], $as($writer))->assertCreated()->json('data.id');
        $this->postJson('/api/v1/candidates', ['full_name' => 'Twin', 'email' => 'api@example.com'], $as($writer))->assertUnprocessable();
        $this->postJson('/api/v1/matches', ['candidate_id' => $id, 'job_id' => Job::query()->value('id')], $as($writer))->assertCreated();

        // Another account's records do not exist for this key.
        $other = $this->admin->account->replicate();
        $other->fill(['name' => 'Other'])->save();
        Candidate::query()->withoutGlobalScopes()->whereKey($id)->update(['account_id' => $other->id]);
        $this->getJson("/api/v1/candidates/{$id}", $as($reader))->assertNotFound();

        $this->assertStringNotContainsString($reader, ApiToken::query()->get()->makeVisible('token_hash')->toJson());
    }

    public function test_an_ai_assistant_can_look_things_up_but_not_change_them(): void
    {
        [, $key] = ApiToken::issue($this->admin, 'Assistant', false);
        $ask = fn (string $method, array $params = []) => $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], ['Authorization' => "Bearer {$key}"])->assertOk();

        $this->assertSame('2025-03-26', $ask('initialize', ['protocolVersion' => '2025-03-26'])->json('result.protocolVersion'));
        $this->assertCount(4, $ask('tools/list')->json('result.tools'));
        $answer = json_decode($ask('tools/call', ['name' => 'search_jobs', 'arguments' => (object) []])->json('result.content.0.text'), true);
        $this->assertSame(Job::query()->count(), $answer['total']);
        $this->assertTrue($ask('tools/call', ['name' => 'delete_jobs'])->json('result.isError'));
        $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['Authorization' => "Bearer {$key}"])->assertStatus(202);
        Livewire::test(AiAssistants::class)->assertOk()->callTableAction('createKey', data: ['name' => 'Laptop']);
        $this->assertFalse(ApiToken::query()->where('name', 'Laptop')->sole()->can_write);
    }

    public function test_webhooks_are_signed_and_never_call_inside_our_network(): void
    {
        foreach (['http://1.1.1.1/x', 'https://127.0.0.1/x', 'https://10.0.0.8/x', 'https://169.254.169.254/latest', 'https://localhost/x', 'https://[::1]/x'] as $bad) {
            $this->assertNull(WebhookSender::publicAddress($bad), $bad);
        }

        Http::fake(['https://1.1.1.1/*' => Http::response('ok')]);
        Livewire::test(ManageWebhooks::class)->callTableAction('create', data: ['name' => 'Zap', 'url' => 'https://1.1.1.1/hook', 'events' => ['candidate.created'], 'is_active' => true])->assertHasNoTableActionErrors();
        $hook = Webhook::query()->sole();
        Livewire::test(ManageWebhooks::class)->callTableAction('test', $hook);
        Http::assertSent(fn ($request) => $request->header('X-OpenATS-Signature')[0] === 'sha256='.hash_hmac('sha256', $request->body(), $hook->secret) && $request['event'] === 'test');

        $this->assertTrue(app(WebhookSender::class)->send($hook, 'candidate.created', ['candidate_id' => 1]));
        $hook->update(['url' => 'https://127.0.0.1/x']);
        $this->assertFalse(app(WebhookSender::class)->send($hook, 'candidate.created', []));
        Http::assertSentCount(2);
    }

    public function test_automations_run_only_when_their_rule_fits(): void
    {
        Mail::fake();
        $match = JobMatch::query()->where('is_dropped', false)->whereHas('stage', fn ($query) => $query->where('name', '!=', 'Shortlisted'))->with(['job.pipeline.stages', 'candidate'])->firstOrFail();
        $stage = $match->job->stages()->firstWhere('name', 'Shortlisted');
        $rule = fn (string $action, array $settings, array $conditions = []) => Automation::query()->create(['name' => $action, 'trigger' => 'match.stage_changed', 'action' => $action, 'settings' => $settings, 'conditions' => $conditions, 'created_by' => $this->admin->id]);
        $tag = $rule('tag', ['tag' => 'Hot'], ['stage' => 'Shortlisted']);
        $task = $rule('task', ['message' => 'Call {{candidate.full_name}}', 'days' => 2]);
        $other = $rule('note', ['message' => 'x'], ['stage' => 'Offered']);
        $broken = $rule('email', ['template_id' => 999999]);
        $match->candidate->update(['email' => 'someone@example.com', 'email_consent' => 'given']);

        app(MatchService::class)->move($match, $stage);

        $this->assertTrue($match->candidate->tags()->where('name', 'Hot')->exists());
        $this->assertTrue(Activity::query()->where('title', 'Call '.$match->candidate->full_name)->exists());
        $this->assertSame([1, 1, 0, 0], [$tag->fresh()->run_count, $task->fresh()->run_count, $other->fresh()->run_count, $broken->fresh()->run_count]);
        // A broken rule says so and does not stop the move.
        $this->assertNotNull($broken->fresh()->last_error);
        $this->assertSame($stage->id, $match->fresh()->stage_id);

        Livewire::test(ManageAutomations::class)->callTableAction('create', data: ['name' => 'Tell owner', 'trigger' => 'candidate.created', 'action' => 'notify', 'is_active' => true])->assertHasNoTableActionErrors();
    }

    public function test_an_import_adds_new_records_explains_skips_and_stays_quiet(): void
    {
        Storage::fake(Attachment::DISK);
        Automation::query()->create(['name' => 'Welcome', 'trigger' => 'candidate.created', 'action' => 'tag', 'settings' => ['tag' => 'New'], 'created_by' => $this->admin->id]);
        $put = function (string $name, string $text): string {
            Storage::disk(Attachment::DISK)->put("imports/{$name}", $text);

            return "imports/{$name}";
        };
        $import = fn (string $kind, string $text): DataImport => app(DataImporter::class)->run($kind, [$put("{$kind}.csv", $text)]);

        $clients = $import('clients', "name,website\nNorth Star,https://north.example\nNorth Star,\n,x\n");
        $this->assertSame(['done', 1, 2], [$clients->status, $clients->created_count, $clients->skipped_count]);
        $this->assertStringContainsString('Line 3: North Star already exists.', $clients->error_log);

        $this->assertSame(1, $import('jobs', "position_name,client,headcount\nWelder,North Star,3\nBad,North Star,zero\n")->created_count);
        $this->assertSame('North Star', Job::query()->where('position_name', 'Welder')->sole()->organization->name);
        $this->assertSame(1, $import('contacts', "full_name,client,email\nLena Roy,North Star,lena@example.com\n")->created_count);
        $this->assertSame('North Star', Contact::query()->where('email', 'lena@example.com')->sole()->organization->name);
        $this->assertSame(1, $import('candidates', "full_name,email\nOmar Khan,omar@example.com\n")->created_count);
        $this->assertSame(0, Automation::query()->sole()->run_count);

        Livewire::test(ManageDataImports::class)->assertCanSeeTableRecords(DataImport::all())->callTableAction('template', data: ['kind' => 'jobs'])->assertFileDownloaded('jobs-template.csv');
    }

    public function test_logs_record_work_and_access_without_secrets(): void
    {
        $candidate = Candidate::query()->firstOrFail();
        $candidate->update(['location' => 'Goa']);
        $this->assertStringContainsString('updated the candidate '.$candidate->full_name, HistoryLog::query()->latest('id')->first()->description());
        $this->get('/administration/logs')->assertOk()->assertSee('updated the candidate');

        $account = $this->admin->account->fresh();
        $account->update(['settings' => ['mail' => ['password' => 'top-secret']] + $account->settings]);
        $log = AuditLog::query()->where('event', 'Settings changed')->latest('id')->first();
        $this->assertContains('mail', $log->payload['fields']);
        $this->assertStringNotContainsString('top-secret', AuditLog::query()->get()->toJson());

        event(new Login('web', $this->admin, false));
        $this->assertTrue(AuditLog::query()->where('event', 'Signed in')->exists());
    }

    public function test_client_stages_can_be_added_but_not_deleted_while_in_use(): void
    {
        $used = Organization::query()->whereNotNull('stage_id')->firstOrFail()->stage;
        Livewire::test(ManageOrganizationStages::class)->callTableAction('create', data: ['name' => 'Renewal'])->callTableAction('delete', $used);
        $this->assertModelExists($used);
        $new = OrganizationStage::query()->where('name', 'Renewal')->sole();
        $this->assertSame((int) OrganizationStage::query()->max('position'), (int) $new->position);
        Livewire::test(ManageOrganizationStages::class)->callTableAction('delete', $new);
        $this->assertModelMissing($new);
    }

    public function test_plan_support_and_web_search(): void
    {
        Livewire::test(SubscriptionDetails::class)->callAction('edit', ['plan' => 'Team', 'seats' => 7]);
        $this->assertSame(['Team', 7], [Subscription::query()->sole()->plan, Subscription::query()->sole()->seats]);

        Livewire::test(Support::class)->assertSee('No mail server')->callAction('contact', ['email' => 'it@example.com'])->assertHasNoActionErrors();
        $this->get('/administration/support')->assertSee('mailto:it@example.com', false);

        $this->assertSame('("PHP Developer" OR "Backend Engineer") "Laravel" "Pune" -"recruiter"', WebSourcing::search(['titles' => ['PHP Developer', 'Backend "Engineer'], 'skills' => ['Laravel'], 'location' => 'Pune', 'without' => ['recruiter']]));
        Livewire::test(WebSourcing::class)->set('data.skills', ['Laravel'])->assertSee('site:linkedin.com/in "Laravel"');
    }

    public function test_doors_to_the_outside_are_shut_until_switched_on(): void
    {
        [, $key] = ApiToken::issue($this->admin, 'Reader', false);
        Livewire::test(ManageApiTokens::class)->assertOk();
        $this->admin->account->fresh()->update(['settings' => null]);
        Auth::logout();
        $this->getJson('/api/v1/jobs', ['Authorization' => "Bearer {$key}"])->assertUnauthorized();

        $this->actingAs($this->person('Manager'));
        foreach (['data-imports', 'logs', 'job-boards', 'automations', 'webhooks', 'open-api', 'organization-stages', 'subscription', 'support'] as $page) {
            $this->assertSame(403, $this->get("/administration/{$page}")->status(), $page);
        }
    }
}
