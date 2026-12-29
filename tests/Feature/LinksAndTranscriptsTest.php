<?php

namespace Tests\Feature;

use App\Filament\Interview\AnswerInterview;
use App\Filament\Pages\Administration\OutsideServicesPage;
use App\Filament\Pages\WebSourcing;
use App\Models\Attachment;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\JobMatch;
use App\Models\Note;
use App\Models\User;
use App\Services\LocalWhisper;
use App\Services\ProfileLinks;
use App\Services\Transcriber;
use App\Support\OutsideServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LinksAndTranscriptsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
        Storage::fake(Attachment::DISK);
        $this->admin = User::query()->where('email', 'admin@openats.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_addresses_are_understood(): void
    {
        foreach ([
            'https://in.linkedin.com/in/Jane-Doe-1a2b3c/?trk=x' => ['https://www.linkedin.com/in/jane-doe-1a2b3c', 'Jane Doe'],
            'linkedin.com/in/jos%C3%A9-silva' => ['https://www.linkedin.com/in/jos%C3%A9-silva', 'José Silva'],
            'https://github.com/devone' => ['https://github.com/devone', 'Devone'],
        ] as $address => [$url, $name]) {
            $this->assertSame([$url, $name], [ProfileLinks::read($address)['url'], ProfileLinks::read($address)['name']]);
        }

        foreach (['https://linkedin.com/company/acme', 'https://evil.example/linkedin.com/in/a', 'https://linkedin.com.evil.example/in/a', 'javascript:alert(1)', 'https://github.com/a/b', 'linkedin.com/in/%3Cscript%3E', ''] as $address) {
            $this->assertNull(ProfileLinks::read($address), $address);
        }
    }

    public function test_someone_is_added_from_a_link_once(): void
    {
        $before = Candidate::query()->count();
        $add = fn (string $url) => Livewire::test(WebSourcing::class)->callAction('addFromLink', ['url' => $url, 'full_name' => 'Jane Doe', 'current_position' => 'Engineer']);
        $add('https://www.linkedin.com/company/acme')->assertHasActionErrors(['url']);
        $add('https://www.linkedin.com/in/jane-doe-1a2b3c/')->assertHasNoActionErrors()->assertRedirect();
        $add('in.linkedin.com/in/Jane-Doe-1a2b3c?x=1')->assertHasNoActionErrors()->assertNotified('Jane Doe is already on file');

        $this->assertSame($before + 1, Candidate::query()->count());
        $candidate = Candidate::query()->where('source', 'LinkedIn')->where('full_name', 'Jane Doe')->sole();
        $this->assertSame(['pending', 'https://www.linkedin.com/in/jane-doe-1a2b3c'], [$candidate->gdpr_consent, $candidate->socialProfiles()->sole()->url]);
        Http::assertNothingSent();
    }

    public function test_linkedin_search_link_uses_its_own_words(): void
    {
        $url = WebSourcing::linkedin(['titles' => ['PHP Developer', 'Laravel Developer'], 'skills' => ['MySQL'], 'without' => ['recruiter'], 'location' => 'Pune']);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertStringStartsWith('https://www.linkedin.com/search/results/people/?', $url);
        $this->assertSame('("PHP Developer" OR "Laravel Developer") "MySQL" "Pune" NOT "recruiter"', $query['keywords']);
    }

    private function provider(array $data): void
    {
        OutsideServices::save($this->admin->account, $data);
        $this->admin->account->refresh();
    }

    private function sent(): Interview
    {
        $match = JobMatch::query()->withoutGlobalScopes()->firstOrFail();
        $interview = Interview::query()->create(['account_id' => $match->account_id, 'match_id' => $match->id, 'mode' => 'voice', 'questions' => ['Why us?', 'When?'], 'created_by' => $this->admin->id]);
        $page = Livewire::test(AnswerInterview::class, ['interview' => $interview->id]);
        OutsideServices::transcribeReady($this->admin->account) ? $page->assertSee('turned into text by') : $page->assertDontSee('turned into text');
        $page->set('recordings.0', UploadedFile::fake()->create('a.webm', 5, 'video/webm'))->set('recordings.1', UploadedFile::fake()->create('b.webm', 5, 'video/webm'))->call('submit')->assertHasNoErrors();

        return $interview;
    }

    public function test_answers_are_written_down_once_and_a_failure_is_tried_again(): void
    {
        $this->provider(['transcribe_provider' => 'groq', 'transcribe_key' => 'voice-key']);
        Http::fake(['https://api.groq.com/openai/v1/audio/transcriptions' => Http::sequence()->push(['text' => ' I like it. '])->push([], 500)->push(['text' => 'In May.'])]);
        $interview = $this->sent();
        $note = fn () => Note::query()->withoutGlobalScopes()->where('body', 'like', 'Transcript of voice interview%');

        while ($interview->fresh()->transcribed_at === null && $interview->fresh()->transcribe_tries < 3) {
            $this->artisan('interviews:transcribe')->assertSuccessful();
        }

        $this->artisan('interviews:transcribe')->assertSuccessful();
        // The first answer was kept, so it was paid for once: three calls, not four.
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer voice-key') && $request->isMultipart());
        $this->assertStringContainsString("Why us?\nI like it.\n\nWhen?\nIn May.", $note()->sole()->body);
        $this->assertStringContainsString('may be wrong', $note()->sole()->body);
    }

    public function test_a_recording_goes_only_to_the_service_the_candidate_was_told_about(): void
    {
        Http::fake();
        $quiet = $this->sent();
        $this->provider(['transcribe_provider' => 'openai', 'transcribe_key' => 'k']);
        $this->artisan('interviews:transcribe');
        $this->assertNull($quiet->fresh()->transcribe);
        Http::assertNothingSent();

        $told = $this->sent();
        $calls = count(Http::recorded());
        $told->fresh()->forceFill(['transcribed_at' => null, 'transcribe_tries' => 0])->saveQuietly();
        $this->provider(['transcribe_provider' => 'groq', 'transcribe_key' => 'k']);
        $this->artisan('interviews:transcribe');
        Http::assertSentCount($calls);
    }

    public function test_settings_test_the_service_and_drop_the_key_when_it_changes(): void
    {
        Http::fake(['http://localhost:9000/v1/audio/transcriptions' => Http::response(['text' => ''])]);
        Livewire::test(OutsideServicesPage::class)->set('data.transcribe_provider', 'own')->call('save')->assertHasErrors(['data.transcribe_url']);
        Livewire::test(OutsideServicesPage::class)->set('data.transcribe_provider', 'own')->set('data.transcribe_url', 'http://localhost:9000/v1')->set('data.transcribe_key', 'abc')
            ->call('testTranscribe')->assertNotified('Transcription works');
        $account = $this->admin->account->refresh();
        $this->assertSame('abc', OutsideServices::get($account, 'transcribe_key'));
        $this->assertStringNotContainsString('abc', json_encode($account->settings['services']));

        Livewire::test(OutsideServicesPage::class)->set('data.transcribe_provider', 'openai')->call('save');
        $this->assertNull(OutsideServices::get($account->refresh(), 'transcribe_key'));
        $this->assertFalse(OutsideServices::transcribeReady($account));
    }

    /** A stand-in program, so the test needs neither Whisper nor a model. */
    private function whisper(string $answer): void
    {
        $folder = storage_path('framework/testing/whisper-'.uniqid());
        File::ensureDirectoryExists($folder);
        File::put($folder.'/small.pt', '');
        File::put($folder.'/tiny.pt', '');
        File::put($folder.'/whisper', "#!/bin/sh\nprintf '%s ' \"\$@\" > '{$folder}/called'\nfor last; do [ \"\$before\" = --output_dir ] && out=\$last; before=\$last; done\n[ -s \"\$1\" ] && printf '%s' '{$answer}' > \"\$out/sound.json\"\n");
        chmod($folder.'/whisper', 0755);
        config(['services.whisper.path' => $folder.'/whisper', 'services.whisper.models' => $folder]);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));
    }

    public function test_whisper_on_this_computer_needs_no_key_and_leaves_nothing_behind(): void
    {
        $this->whisper('{"text":" Hello there. "}');
        Http::fake();
        Livewire::test(OutsideServicesPage::class)->set('data.transcribe_provider', 'local')->assertSee('Found on this computer')->call('testTranscribe')->assertNotified('Transcription works');
        $account = $this->admin->account->refresh();

        $this->assertSame('Hello there.', app(Transcriber::class)->text($account, 'sound', 'a.webm; rm -rf x'));
        $called = File::get(config('services.whisper.models').'/called');
        $this->assertStringContainsString('--model small ', $called);
        $this->assertStringNotContainsString('rm -rf', $called);
        $this->assertSame([], Storage::disk('local')->allFiles('whisper'));

        // A model that is not here would be downloaded, so the one that is here is used.
        $this->provider(['transcribe_provider' => 'local', 'transcribe_whisper' => 'large-v3']);
        app(Transcriber::class)->text($account->refresh(), 'sound', 'a.webm');
        $this->assertStringContainsString('--model small ', File::get(config('services.whisper.models').'/called'));
        Http::assertNothingSent();
    }

    public function test_whisper_starts_in_its_own_process_after_an_interview(): void
    {
        $this->whisper('{"text":"Yes."}');
        $this->provider(['transcribe_provider' => 'local']);
        Process::fake();
        $interview = $this->sent();
        Process::assertRan(fn ($process) => str_contains(implode(' ', (array) $process->command), "'interviews:transcribe' '{$interview->id}'"));
        $this->assertSame('our own server', $interview->fresh()->transcribe);
    }

    public function test_a_missing_whisper_is_said_plainly(): void
    {
        config(['services.whisper.path' => '/nowhere/whisper']);
        $this->assertFalse(LocalWhisper::ready());
        Livewire::test(OutsideServicesPage::class)->set('data.transcribe_provider', 'local')->assertSee('Whisper was not found')->call('testTranscribe')->assertNotified('Transcription does not work yet');
    }

    /** The process started from a web request has no HOME, and found no model there. */
    public function test_models_are_found_without_a_home_variable(): void
    {
        config(['services.whisper.models' => null]);
        $home = getenv('HOME');
        $with = LocalWhisper::models();
        putenv('HOME');

        try {
            $this->assertSame($with, LocalWhisper::models());
        } finally {
            putenv("HOME={$home}");
        }
    }
}
