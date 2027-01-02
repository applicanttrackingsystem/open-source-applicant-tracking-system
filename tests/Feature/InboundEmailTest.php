<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Candidate;
use App\Models\EmailMessage;
use App\Models\User;
use App\Services\Mailbox\InboundEmailIngest;
use App\Support\InboxForwarding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundEmailTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['mail.inbound.domain' => 'inbound.test', 'mail.inbound.secret' => 's3cr3t']);
        $this->account = User::query()->where('email', 'admin@openats.test')->firstOrFail()->account;
    }

    private function forwardingAddress(): string
    {
        return InboxForwarding::address($this->account);
    }

    /* Rule: a forwarded email from someone on file is filed against that person. */
    public function test_ingest_files_email_against_a_matching_candidate(): void
    {
        $owner = User::query()->where('account_id', $this->account->id)->value('id');
        $candidate = Candidate::query()->create([
            'account_id' => $this->account->id, 'full_name' => 'Known Person', 'email' => 'known@example.com',
            'owner_id' => $owner, 'created_by' => $owner,
        ]);

        $message = app(InboundEmailIngest::class)->ingest($this->account, [
            'from' => 'Known@example.com', 'subject' => 'Re: your role', 'body' => '<p>hello</p>', 'message_id' => 'msg-1',
            'to' => [$this->forwardingAddress()],
        ]);

        $this->assertNotNull($message);
        $this->assertNull($message->integration_id);
        $this->assertSame('inbox', $message->folder);
        $this->assertSame($candidate->id, $message->entity_id);
        $this->assertSame($candidate->getMorphClass(), $message->entity_type);
        $this->assertTrue($message->entity->is($candidate));
        $this->assertSame('known@example.com', $message->from_email);
    }

    /* Rule: a forwarded email from nobody on file creates a candidate from the sender. */
    public function test_ingest_creates_a_candidate_when_nobody_matches(): void
    {
        $message = app(InboundEmailIngest::class)->ingest($this->account, [
            'from' => 'new.lead@example.com', 'from_name' => 'New Lead', 'subject' => 'Application', 'message_id' => 'msg-2',
        ]);

        $candidate = Candidate::query()->where('account_id', $this->account->id)->where('email', 'new.lead@example.com')->first();
        $this->assertNotNull($candidate);
        $this->assertSame('New Lead', $candidate->full_name);
        $this->assertSame('Forwarded email', $candidate->source);
        $this->assertSame($candidate->id, $message->entity_id);
    }

    /* Rule: the same message forwarded twice is stored once. */
    public function test_ingest_is_idempotent_on_message_id(): void
    {
        $payload = ['from' => 'dup@example.com', 'subject' => 'Hi', 'message_id' => 'msg-dup'];

        app(InboundEmailIngest::class)->ingest($this->account, $payload);
        $second = app(InboundEmailIngest::class)->ingest($this->account, $payload);

        $this->assertNull($second);
        $this->assertSame(1, EmailMessage::query()->where('account_id', $this->account->id)->where('external_id', 'msg-dup')->count());
    }

    /* Rule: the webhook accepts a correctly signed message for a known forwarding address. */
    public function test_webhook_ingests_with_the_right_secret(): void
    {
        $response = $this->withHeaders(['X-Inbound-Secret' => 's3cr3t'])->postJson('/api/inbound/email', [
            'from' => 'Sender <sender@example.com>',
            'to' => $this->forwardingAddress(),
            'subject' => 'Forwarded CV',
            'text' => 'See attached.',
            'message_id' => 'wh-1',
        ]);

        $response->assertOk()->assertJson(['status' => 'ingested']);
        $this->assertDatabaseHas('email_messages', ['account_id' => $this->account->id, 'external_id' => 'wh-1', 'integration_id' => null]);
    }

    /* Rule: a wrong or missing secret is refused. */
    public function test_webhook_rejects_a_bad_secret(): void
    {
        $this->withHeaders(['X-Inbound-Secret' => 'wrong'])->postJson('/api/inbound/email', [
            'from' => 'sender@example.com', 'to' => $this->forwardingAddress(), 'message_id' => 'wh-2',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('email_messages', ['external_id' => 'wh-2']);
    }

    /* Rule: an address with no matching workspace is ignored, not ingested. */
    public function test_webhook_ignores_an_unknown_address(): void
    {
        $this->withHeaders(['X-Inbound-Secret' => 's3cr3t'])->postJson('/api/inbound/email', [
            'from' => 'sender@example.com', 'to' => 'candidates+nope@inbound.test', 'message_id' => 'wh-3',
        ])->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertDatabaseMissing('email_messages', ['external_id' => 'wh-3']);
    }
}
