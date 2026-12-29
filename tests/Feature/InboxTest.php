<?php

namespace Tests\Feature;

use App\Filament\Pages\Inbox;
use App\Models\Candidate;
use App\Models\EmailIntegration;
use App\Models\EmailMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private EmailIntegration $mailbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::query()->where('email', 'admin@openats.test')->firstOrFail());
        $this->mailbox = EmailIntegration::query()->create(['user_id' => auth()->id(), 'provider' => 'smtp', 'email' => 'me@example.com', 'credentials_encrypted' => '']);
    }

    private function form(array $extra = []): array
    {
        return $extra + ['integration_id' => $this->mailbox->id, 'to' => ['sam@example.com'], 'subject' => 'Hello', 'body' => '<p>Hi {{candidate.full_name}}</p>'];
    }

    /* Rule: nothing is called "sent" unless a real mail server took it. */
    public function test_without_a_mail_server_the_message_stays_a_draft(): void
    {
        config(['mail.default' => 'log']);

        Livewire::test(Inbox::class)->callAction('compose', data: $this->form());

        $this->assertSame('drafts', EmailMessage::query()->where('subject', 'Hello')->value('folder'));
    }

    public function test_message_is_sent_with_the_candidate_name_filled_in(): void
    {
        config(['mail.mailers.testing' => ['transport' => 'array'], 'mail.default' => 'testing']);
        Candidate::query()->create(['full_name' => 'Sam <b>Lee</b>', 'email' => 'sam@example.com', 'owner_id' => auth()->id(), 'created_by' => auth()->id()]);

        Livewire::test(Inbox::class)->callAction('compose', data: $this->form());

        $sent = Mail::mailer('testing')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('Sam &lt;b&gt;Lee', $sent[0]->getOriginalMessage()->getHtmlBody());
        $this->assertSame('sent', EmailMessage::query()->where('subject', 'Hello')->value('folder'));
    }

    /* Rule: a person reads only the mail of their own mailbox, and scripts never run. */
    public function test_other_peoples_mail_is_hidden_and_bodies_are_cleaned(): void
    {
        $other = User::query()->whereKeyNot(auth()->id())->first() ?? tap(auth()->user()->replicate(), function (User $user): void {
            $user->email = 'other@openats.test';
            $user->save();
        });
        $theirs = EmailIntegration::query()->create(['user_id' => $other->id, 'provider' => 'smtp', 'email' => 'them@example.com', 'credentials_encrypted' => '']);
        $row = fn ($mailbox, $subject) => EmailMessage::query()->create(['account_id' => auth()->user()->account_id, 'integration_id' => $mailbox->id, 'folder' => 'inbox', 'subject' => $subject, 'body' => '<p>Text</p><script>alert(1)</script>']);
        $hidden = $row($theirs, 'Private to them');
        $mine = $row($this->mailbox, 'For me');

        Livewire::test(Inbox::class)
            ->assertSee('For me')->assertDontSee('Private to them')
            ->call('selectMessage', $hidden->id)->assertSet('selectedMessageId', null)
            ->call('selectMessage', $mine->id)->assertDontSee('alert(1)', false);
    }
}
