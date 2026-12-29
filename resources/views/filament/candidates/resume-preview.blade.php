@php($resume = app(\App\Services\ResumeBuilder::class)->build($this->getRecord(), $this->mountedActions[0]['data']['version'] ?? 'original'))

@include('filament.candidates.resume', $resume)
