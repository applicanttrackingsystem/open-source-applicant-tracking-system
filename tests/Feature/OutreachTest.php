<?php

namespace Tests\Feature;

use App\Filament\Interview\AnswerInterview;
use App\Filament\Pages\Administration\OutsideServicesPage;
use App\Filament\Pages\GithubSourcing;
use App\Filament\Pages\Inbox;
use App\Filament\Pages\Settings\Integrations;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Vendors\Pages\ManageVendors;
use App\Filament\Vendor\VendorPortal;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Models\Interview;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Note;
use App\Models\Role;
use App\Models\SavedView;
use App\Models\Skill;
use App\Models\SmsMessage;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSubmission;
use App\Services\GithubProfiles;
use App\Services\Mailbox\ImapClient;
use App\Services\Mailbox\MailboxSync;
use App\Services\Mailbox\MimeMessage;
use App\Support\OutsideServices;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OutreachTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function switchOn(string $feature): void
    {
        $account = $this->admin->account;
        $account->update(['settings' => array_replace_recursive($account->settings ?? [], ['features' => [$feature => true]])]);
    }

    private function header(string $action): TestAction
    {
        return TestAction::make($action)->schemaComponent('header_actions', schema: 'headerInfolist');
    }

    private function services(array $data): void
    {
        OutsideServices::save($this->admin->account, $data);
        $this->admin->account->refresh();
    }

    /** These filters used to search for the text "1", whatever was typed. */
    public function test_candidate_filters_use_what_was_typed(): void
    {
        $wanted = Candidate::query()->firstOrFail();
        $wanted->update(['full_name' => 'Zubin Quartz', 'email' => 'zubin@example.com', 'phone' => '+91 98200 77777', 'reference' => 'REF-ZQ', 'medium' => 'Podcast', 'referrer_name' => 'Ola Nord']);
        $others = Candidate::query()->whereKeyNot($wanted->id)->get();

        foreach (['candidate_name' => 'Quartz', 'candidate_email' => 'zubin@', 'candidate_phone' => '77777', 'candidate_reference' => 'ZQ', 'medium' => 'Podcast', 'referrer_name' => 'Nord'] as $field => $value) {
            Livewire::test(ListCandidates::class)->set("tableDeferredFilters.candidate_fields.{$field}", $value)->call('applyTableFilters')
                ->assertCanSeeTableRecords([$wanted])->assertCanNotSeeTableRecords($others);
        }
    }

    public function test_export_needs_permission_and_follows_the_filters(): void
    {
        $viewer = $this->admin->replicate();
        $viewer->fill(['email' => 'viewer@example.com'])->save();
        $viewer->roles()->attach(Role::query()->where('name', 'Viewer')->firstOrFail());
        $this->assertFalse($viewer->hasPermission('candidates.export'));

        $this->actingAs($viewer);
        Livewire::test(ListCandidates::class)->assertTableActionHidden('export');
        $this->actingAs($this->admin);
        $one = Candidate::query()->firstOrFail();
        $other = Candidate::query()->where('full_name', '!=', $one->full_name)->firstOrFail();
        $file = Livewire::test(ListCandidates::class)->set('tableSearch', $one->full_name)->callTableAction('export')->effects['download'];
        $csv = base64_decode($file['content']);
        $this->assertStringContainsString($one->full_name, $csv);
        $this->assertStringNotContainsString($other->full_name, $csv);
    }

    public function test_profile_menu_merges_exports_and_archives(): void
    {
        [$keep, $other] = Candidate::query()->limit(2)->get()->all();
        $other->notes()->create(['account_id' => $other->account_id, 'body' => 'Moved along', 'created_by' => $this->admin->id]);
        $page = fn () => Livewire::test(ViewCandidate::class, ['record' => $keep->id]);

        $page()->callAction($this->header('mergeCandidate'), ['other' => $other->id])->assertHasNoErrors();
        $this->assertSoftDeleted($other);
        $this->assertTrue($keep->notes()->where('body', 'Moved along')->exists());

        $download = $page()->callAction($this->header('exportCandidate'))->effects['download'];
        $this->assertSame($keep->full_name, json_decode(base64_decode($download['content']), true)['candidate']['full_name']);

        $page()->callAction($this->header('archiveCandidate'));
        $this->assertSoftDeleted($keep);
    }

    public function test_a_view_brings_back_filters_search_and_columns(): void
    {
        $list = Livewire::test(ListCandidates::class)->set('tableSearch', 'Rahul')->set('tableDeferredFilters.candidate_fields.candidate_name', 'Rahul')->call('applyTableFilters');
        $columns = $list->get('tableColumns');
        $index = collect($columns)->search(fn (array $column) => $column['isToggleable'] && $column['isToggled']);
        $columns[$index]['isToggled'] = false;
        $list->call('applyTableColumnManager', $columns)->callTableAction('saveView', data: ['name' => 'My view', 'shared' => true])->assertHasNoTableActionErrors();
        $view = SavedView::query()->sole();

        $colleague = $this->admin->replicate();
        $colleague->fill(['email' => 'second@example.com'])->save();
        $colleague->roles()->attach(Role::query()->where('name', 'Admin')->firstOrFail());
        $this->actingAs($colleague);
        $fresh = Livewire::test(ListCandidates::class)->callTableAction("savedView{$view->id}")
            ->assertSet('tableSearch', 'Rahul')->assertSet('tableFilters.candidate_fields.candidate_name', 'Rahul');
        $this->assertFalse(collect($fresh->get('tableColumns'))->firstWhere('name', $columns[$index]['name'])['isToggled']);
        // Shared views may be used, not deleted, by others.
        $fresh->assertTableActionHidden('deleteViews');

        $view->update(['shared_with' => []]);
        Livewire::test(ListCandidates::class)->assertTableActionDoesNotExist("savedView{$view->id}");
    }

    private function rawMail(string $from, string $id): string
    {
        $resume = chunk_split(base64_encode('%PDF-1.4 resume'));

        return str_replace("\n", "\r\n", <<<MAIL
        From: "Doe, Jane <x@fake.example>" <{$from}>
        To: Me <me@example.com>
        Subject: =?UTF-8?B?UsOpc3Vtw6k=?=
        Date: Mon, 28 Dec 2026 10:00:00 +0000
        Message-ID: <{$id}>
        Content-Type: multipart/mixed; boundary="out"

        --out
        Content-Type: multipart/alternative; boundary=in

        --in
        Content-Type: text/plain; charset=utf-8

        plain
        --in
        Content-Type: text/html; charset=iso-8859-1
        Content-Transfer-Encoding: quoted-printable

        <p>Caf=E9</p><script>alert(1)</script>
        --in--
        --out
        Content-Type: application/pdf; name="cv.pdf"
        Content-Disposition: attachment; filename="../cv.pdf"
        Content-Transfer-Encoding: base64

        {$resume}
        --out
        Content-Type: application/octet-stream
        Content-Disposition: attachment; filename="run.exe"

        bad
        --out--
        MAIL);
    }

    /** A mail server that has its answers ready. @param array<int, string> $answers */
    private function server(array $answers): void
    {
        $this->app->instance(MailboxSync::class, new class($answers) extends MailboxSync
        {
            /** @var array<int, resource> */
            private array $ends = [];

            public function __construct(private array $answers) {}

            public function open(string $host): ImapClient
            {
                [$client, $server] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
                fwrite($server, implode('', $this->answers));
                stream_socket_shutdown($server, STREAM_SHUT_WR);
                $this->ends[] = $server;

                return new ImapClient($client);
            }
        });
    }

    private function mailbox(): EmailIntegration
    {
        return EmailIntegration::query()->create(['user_id' => $this->admin->id, 'provider' => 'gmail', 'email' => 'me@example.com', 'credentials_encrypted' => ['imap_host' => 'imap.gmail.com', 'smtp_host' => 'smtp.gmail.com', 'password' => 'app-secret']]);
    }

    public function test_only_mail_from_people_on_file_comes_in(): void
    {
        Storage::fake(Attachment::DISK);
        $candidate = Candidate::query()->whereNotNull('email')->firstOrFail();
        $mail = $this->rawMail($candidate->email, 'one@mail');
        $known = "From: {$candidate->email}\r\n\r\n";
        $stranger = "From: Bank <private@bank.example>\r\n\r\n";
        $this->server([
            "* OK ready\r\n", "A1 OK in\r\n", "* OK [UIDVALIDITY 77] ok\r\n* 2 EXISTS\r\nA2 OK\r\n", "* SEARCH 5 9\r\nA3 OK\r\n",
            '* 1 FETCH (UID 5 RFC822.SIZE 900 BODY[HEADER.FIELDS (FROM)] {'.strlen($stranger)."}\r\n{$stranger})\r\n",
            '* 2 FETCH (UID 9 RFC822.SIZE 900 BODY[HEADER.FIELDS (FROM)] {'.strlen($known)."}\r\n{$known})\r\nA4 OK\r\n",
            '* 2 FETCH (UID 9 BODY[] {'.strlen($mail)."}\r\n{$mail})\r\nA5 OK\r\n",
        ]);
        $mailbox = $this->mailbox();

        $this->assertSame(1, app(MailboxSync::class)->run($mailbox));
        $this->assertNull($mailbox->fresh()->last_error);
        $this->assertSame([9, 77], [(int) $mailbox->fresh()->last_uid, (int) $mailbox->fresh()->uid_validity]);

        $message = EmailMessage::query()->where('integration_id', $mailbox->id)->sole();
        $this->assertSame(['inbox', 'Résumé', $candidate->id, $candidate->email], [$message->folder, $message->subject, $message->entity_id, $message->from_email]);
        $this->assertStringContainsString('Café', $message->body);
        $this->assertStringNotContainsString('script', $message->body);
        // The resume is kept, the program is not.
        $this->assertSame(['cv.pdf'], $candidate->attachments()->pluck('file_name')->all());
        $this->assertStringNotContainsString('app-secret', (string) $mailbox->getRawOriginal('credentials_encrypted').$mailbox->toJson());

        Livewire::test(Inbox::class)->call('selectMessage', $message->id)->assertSee('Résumé')
            ->mountAction('compose', ['reply' => $message->id])->assertActionDataSet(['to' => [$candidate->email], 'subject' => 'Re: Résumé']);
    }

    public function test_one_unreadable_mailbox_does_not_stop_the_others(): void
    {
        $broken = $this->mailbox();
        EmailIntegration::query()->whereKey($broken->id)->toBase()->update(['credentials_encrypted' => 'not readable']);
        $this->server(["* OK ready\r\n", "A1 NO wrong\r\n"]);
        $good = EmailIntegration::query()->create(['user_id' => $this->admin->id, 'provider' => 'gmail', 'email' => 'other@example.com', 'credentials_encrypted' => ['imap_host' => 'imap.gmail.com', 'password' => 'x']]);

        $this->artisan('mail:fetch')->assertSuccessful();
        $this->assertNotNull($good->fresh()->last_error);
        $this->assertSame('Not connected', $broken->fresh()->statusLabel());
        Livewire::test(Integrations::class)->assertSee('Not connected');
    }

    public function test_a_refused_mailbox_is_reported_and_not_saved(): void
    {
        $this->server(["* OK ready\r\n", "A1 NO wrong\r\n"]);
        $before = EmailIntegration::query()->count();
        Livewire::test(Integrations::class)->callTableAction('connectMailbox', data: ['provider' => 'gmail', 'email' => 'me@example.com', 'password' => 'abcd efgh'])->assertNotified('Not connected');
        $this->assertSame($before, EmailIntegration::query()->count());

        $mailbox = $this->mailbox();
        app(MailboxSync::class)->run($mailbox);
        $this->assertStringContainsString('refused', $mailbox->fresh()->last_error);

        // No addresses inside our own network, and no second command hidden in a password.
        foreach (['127.0.0.1', '10.0.0.1', 'localhost', 'a@b', 'imap.example.com:25'] as $host) {
            try {
                ImapClient::connect($host);
                $this->fail($host);
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('cannot be used', $exception->getMessage());
            }
        }

        $this->assertSame(['real@example.com'], MimeMessage::emails('"boss@company.com" <real@example.com>'));
    }

    public function test_sms_goes_only_to_people_who_can_get_it(): void
    {
        $sid = 'AC'.str_repeat('a', 32);
        Http::fake(['https://api.twilio.com/*' => fn ($request) => $request['To'] === '+919820012345' ? Http::response(['sid' => 'SM1'], 201) : Http::response(['message' => 'Not a mobile number'], 400)]);
        [$fine, $wrong, $noCode, $refused] = Candidate::query()->limit(4)->get()->all();
        $fine->update(['phone' => '+91 98200-12345', 'gdpr_consent' => 'given', 'email_consent' => 'given']);
        $wrong->update(['phone' => '+91 98200 12346', 'gdpr_consent' => 'given', 'email_consent' => 'given']);
        $noCode->update(['phone' => '98200 12347']);
        $refused->update(['phone' => '+919820012348', 'gdpr_consent' => 'refused']);

        Livewire::test(ListCandidates::class)->assertTableBulkActionHidden('sms');
        $this->services(['twilio_sid' => $sid, 'twilio_token' => 'quiet', 'twilio_from' => '+14155550100']);
        Livewire::test(ListCandidates::class)->callTableBulkAction('sms', [$fine, $wrong, $noCode, $refused], ['body' => 'Hi {{candidate.full_name}}'])->assertNotified('Sent 1, skipped 2, failed 1');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['To'] === '+919820012345' && $request['Body'] === 'Hi '.$fine->full_name && $request->hasHeader('Authorization'));
        $this->assertSame(['sent', 'SM1'], [SmsMessage::query()->where('candidate_id', $fine->id)->sole()->status, SmsMessage::query()->where('candidate_id', $fine->id)->sole()->external_id]);
        $this->assertSame('Not a mobile number', SmsMessage::query()->where('candidate_id', $wrong->id)->sole()->error);
        $this->get("/candidates/{$fine->id}")->assertOk()->assertSee('SMS');
    }

    public function test_saved_keys_are_encrypted_hidden_and_tied_to_their_account(): void
    {
        $sid = 'AC'.str_repeat('b', 32);
        $page = Livewire::test(OutsideServicesPage::class)->set('data.twilio_sid', $sid)->set('data.twilio_token', 'top-secret')->set('data.hunter_key', 'hunt')->call('save')->assertHasNoErrors();
        $account = $this->admin->account->refresh();
        $this->assertStringNotContainsString('top-secret', json_encode($account->settings).json_encode($page->get('data')));
        $this->assertSame('top-secret', OutsideServices::get($account, 'twilio_token'));

        Livewire::test(OutsideServicesPage::class)->call('save');
        $this->assertSame('top-secret', OutsideServices::get($account->refresh(), 'twilio_token'));
        Livewire::test(OutsideServicesPage::class)->set('data.twilio_sid', 'AC'.str_repeat('c', 32))->call('save');
        $this->assertNull(OutsideServices::get($account->refresh(), 'twilio_token'));
        $this->assertSame('hunt', OutsideServices::get($account, 'hunter_key'));
    }

    public function test_an_email_is_looked_up_and_saved(): void
    {
        $candidate = Candidate::query()->firstOrFail();
        $candidate->update(['email' => null, 'full_name' => 'Ada Byron', 'current_company' => 'Engines Ltd']);
        $this->services(['hunter_key' => 'hunt']);
        Http::fake(['https://api.hunter.io/v2/email-finder*' => Http::response(['data' => ['email' => 'ada@engines.example', 'score' => 91]])]);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->id])->callAction($this->header('findEmail'));
        $this->assertSame('ada@engines.example', $candidate->fresh()->email);
        Http::assertSent(fn ($request) => $request->hasHeader('X-API-KEY', 'hunt') && ! str_contains($request->url(), 'hunt&') && $request['company'] === 'Engines Ltd');
    }

    public function test_developers_are_found_and_added_without_their_email(): void
    {
        Skill::query()->firstOrCreate(['name' => 'PHP']);
        Http::fake([
            'https://api.github.com/search/users*' => Http::response(['total_count' => 1, 'items' => [['login' => 'devone']]]),
            'https://api.github.com/users/devone/repos*' => Http::response([['language' => 'PHP', 'fork' => false], ['language' => 'Rust', 'fork' => true]]),
            'https://api.github.com/users/devone' => Http::response(['login' => 'devone', 'name' => 'Dev One', 'company' => '@acme', 'location' => 'Pune', 'bio' => 'Builds', 'email' => 'dev@one.example', 'public_repos' => 3, 'followers' => 8, 'created_at' => '2015-01-01T00:00:00Z']),
        ]);

        $page = Livewire::test(GithubSourcing::class)->set('data.language', 'PHP')->set('data.location', 'Pune')->call('search')->assertSee('Dev One');
        Http::assertSent(fn ($request) => ($request['q'] ?? '') === 'language:"PHP" location:"Pune" type:user');
        $page->callTableAction('add', 'devone');
        $page->callTableAction('add', 'devone');

        $candidate = Candidate::query()->where('source', 'GitHub')->sole();
        $this->assertSame(['Dev One', null, 'Pune', 'acme', 'pending'], [$candidate->full_name, $candidate->email, $candidate->location, $candidate->current_company, $candidate->gdpr_consent]);
        $this->assertSame(['PHP'], $candidate->skills()->pluck('name')->all());
        $this->assertStringNotContainsString('dev@one.example', $candidate->socialProfiles()->get()->toJson());

        foreach (['https://github.com/a/b', 'https://evil.example/github.com/a', 'https://github.com.evil.example/a', 'javascript:alert(1)'] as $url) {
            $this->assertNull(GithubProfiles::login($url), $url);
        }
    }

    public function test_an_agency_sees_only_its_jobs_and_candidates(): void
    {
        Storage::fake(Attachment::DISK);
        $this->switchOn('vendors');
        [$mine, $hidden] = Job::query()->limit(2)->get()->all();
        Job::query()->update(['status' => 'active', 'is_archived' => false]);
        $known = Candidate::query()->whereNotNull('email')->whereDoesntHave('matches', fn ($query) => $query->where('job_id', $mine->id))->first() ?? Candidate::query()->whereNotNull('email')->firstOrFail();

        Livewire::test(ManageVendors::class)->callTableAction('create', data: ['name' => 'Talent Co', 'jobs' => [$mine->id], 'is_active' => true])->assertHasNoTableActionErrors();
        $vendor = Vendor::query()->sole();
        $link = $vendor->link();
        Auth::logout();

        $this->get($link)->assertOk()->assertSee($mine->position_name)->assertDontSee($hidden->position_name);
        $this->get(route('vendor.portal', ['vendor' => $vendor->id, 'key' => str_repeat('x', 40)]))->assertNotFound();

        $send = fn (string $name, string $email, int $job) => Livewire::test(VendorPortal::class, ['vendor' => $vendor->id, 'key' => $vendor->portal_key])
            ->set('data.job_id', $job)->set('data.full_name', $name)->set('data.email', $email)->set('data.consent', true)
            ->set('data.resume', [UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf')])->call('submit');
        $send('New Person', 'new@example.com', $mine->id)->assertHasNoErrors()->assertSee('New Person');
        $send('Some Name', $known->email, $mine->id)->assertHasNoErrors()->assertSee('Already on file');
        $send('New Person', 'new@example.com', $hidden->id)->assertHasErrors(['data.job_id']);

        $this->assertSame([false, true], VendorSubmission::query()->withoutGlobalScopes()->orderBy('id')->pluck('was_known')->all());
        $this->assertSame($known->full_name, $known->fresh()->full_name);
        $this->assertSame(['Vendor', 'pending'], array_values(Candidate::query()->withoutGlobalScopes()->where('email', 'new@example.com')->sole()->only(['source', 'gdpr_consent'])));

        // An open page dies with its link.
        $open = Livewire::test(VendorPortal::class, ['vendor' => $vendor->id, 'key' => $vendor->portal_key]);
        $vendor->update(['is_active' => false]);
        $open->call('submit')->assertNotFound();
        $this->get($link)->assertNotFound();
    }

    public function test_a_spoken_interview_is_saved_once(): void
    {
        Storage::fake(Attachment::DISK);
        $match = JobMatch::query()->firstOrFail();
        $interview = Interview::query()->create(['account_id' => $match->account_id, 'match_id' => $match->id, 'mode' => 'voice', 'questions' => ['Why us?', 'When can you start?'], 'created_by' => $this->admin->id]);
        Auth::logout();
        $sound = fn () => UploadedFile::fake()->create('answer.webm', 20, 'video/webm');

        $page = Livewire::test(AnswerInterview::class, ['interview' => $interview->id])->assertSee('Record answer');
        $page->set('recordings.0', $sound())->call('submit')->assertHasErrors(['recordings.1']);
        $page->set('recordings.1', UploadedFile::fake()->create('answer.webm', 1, 'text/x-php'))->call('submit')->assertHasErrors(['recordings.1']);
        $page->set('recordings.1', $sound())->call('submit')->assertHasNoErrors()->assertSee('have been received');
        $page->call('submit');

        $files = Attachment::query()->where('entity_id', $match->candidate_id)->where('file_name', 'like', 'Interview answer%')->get();
        $this->assertCount(2, $files);
        Storage::disk(Attachment::DISK)->assertExists($files[0]->storage_path);
        $this->assertSame(1, Note::query()->withoutGlobalScopes()->where('body', 'like', 'Voice interview%')->count());
    }
}
