<x-filament::section>
    @if ($interview->submitted_at)
        <p>Thank you. Your answers have been received.</p>
    @elseif ($interview->mode === 'voice')
        <p class="mb-4 text-sm text-gray-500">Record a spoken answer to each question, up to 3 minutes each. Your browser asks to use your microphone. You can record again before you send. You can send once. The recordings are stored with your application and only the hiring team listens to them.@if ($toldAbout) They are also turned into text by {{ $toldAbout }}.@endif</p>
        <form wire:submit="submit" class="space-y-6">
            @foreach ($interview->questions as $index => $question)
                <div wire:key="question-{{ $index }}" class="space-y-2 rounded-lg border border-gray-200 p-4"
                    x-data="{
                        recorder: null, stream: null, timer: null, seconds: 0, state: 'idle', url: null, problem: '',
                        say() { speechSynthesis.cancel(); speechSynthesis.speak(new SpeechSynthesisUtterance($refs.question.textContent)) },
                        async start() {
                            this.problem = '';
                            window.speechSynthesis?.cancel();
                            try { this.stream = await navigator.mediaDevices.getUserMedia({ audio: true }) }
                            catch (e) { this.problem = 'The microphone could not be used. Allow it in your browser and try again.'; return }
                            const parts = [];
                            this.recorder = new MediaRecorder(this.stream, { audioBitsPerSecond: 48000 });
                            this.recorder.ondataavailable = e => parts.push(e.data);
                            this.recorder.onstop = () => {
                                clearInterval(this.timer);
                                this.stream.getTracks().forEach(track => track.stop());
                                const type = this.recorder.mimeType.split(';')[0];
                                const file = new File(parts, 'answer.' + (type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm'), { type });
                                if (this.url) URL.revokeObjectURL(this.url);
                                this.url = URL.createObjectURL(file);
                                this.state = 'saving';
                                $wire.upload('recordings.{{ $index }}', file, () => this.state = 'saved', () => { this.state = 'idle'; this.problem = 'The recording could not be sent. Try again.' });
                            };
                            this.seconds = 0;
                            this.recorder.start();
                            this.state = 'recording';
                            this.timer = setInterval(() => { if (++this.seconds >= 180) this.recorder.stop() }, 1000);
                        },
                    }">
                    <p class="font-medium" x-ref="question">{{ $question }}</p>
                    <div class="flex flex-wrap items-center gap-2" wire:ignore>
                        <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-speaker-wave" x-show="'speechSynthesis' in window" x-on:click="say()">Read aloud</x-filament::button>
                        <x-filament::button type="button" size="sm" icon="heroicon-m-microphone" x-show="state !== 'recording'" x-bind:disabled="state === 'saving'" x-on:click="start()"><span x-text="state === 'saved' ? 'Record again' : 'Record answer'">Record answer</span></x-filament::button>
                        <x-filament::button type="button" size="sm" color="danger" icon="heroicon-m-stop" x-cloak x-show="state === 'recording'" x-on:click="recorder.stop()">Stop</x-filament::button>
                        <span class="text-sm text-gray-500" role="status" x-text="{ recording: 'Recording ' + seconds + ' s', saving: 'Saving…', saved: 'Saved' }[state] ?? ''"></span>
                        <audio controls x-cloak x-show="url && state !== 'recording'" x-bind:src="url" class="h-9"></audio>
                    </div>
                    <p class="text-sm text-danger-600" x-show="problem" x-text="problem"></p>
                    @error("recordings.$index") <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <x-filament::button type="submit" wire:loading.attr="disabled">Send answers</x-filament::button>
        </form>
    @else
        <p class="mb-4 text-sm text-gray-500">Answer in your own words. You can send your answers once. They are stored with your application.</p>
        <form wire:submit="submit" class="space-y-6">
            {{ $this->form }}
            <x-filament::button type="submit" wire:loading.attr="disabled">Send answers</x-filament::button>
        </form>
    @endif
</x-filament::section>
