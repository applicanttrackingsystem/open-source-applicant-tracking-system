<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: {{ $font === 'serif' ? 'DejaVu Serif' : 'DejaVu Sans' }}, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 22px; margin: 0 0 2px; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid #d1d5db; padding-bottom: 2px; margin: 16px 0 6px; }
        .muted { color: #6b7280; }
        .item { margin-bottom: 8px; }
        .watermark { position: fixed; top: 40%; left: 10%; font-size: 60px; color: #e5e7eb; transform: rotate(-30deg); }
        .skill { display: inline-block; border: 1px solid #d1d5db; padding: 1px 6px; margin: 0 3px 3px 0; }
    </style>
</head>
<body>
    @if ($watermark)<div class="watermark">{{ $watermark }}</div>@endif
    @if ($logo)<img src="{{ $logo }}" style="height: 36px; float: right;">@endif
    <h1>{{ $candidate->full_name }}</h1>
    <div class="muted">{{ collect([$candidate->current_position, $candidate->current_company])->filter()->implode(' · ') }}</div>

    @if (in_array('contact', $sections))
        <div class="muted">{{ collect([$candidate->email, $candidate->phone, $candidate->location])->filter()->implode(' · ') }}</div>
    @endif

    @if (in_array('summary', $sections) && $candidate->description)
        <h2>Summary</h2>
        <div>{!! nl2br(e($candidate->description)) !!}</div>
    @endif

    @if (in_array('experience', $sections) && $candidate->experiences->isNotEmpty())
        <h2>Experience</h2>
        @foreach ($candidate->experiences as $experience)
            <div class="item">
                <strong>{{ $experience->job_title }}</strong>, {{ $experience->employer }}
                <div class="muted">{{ $experience->start_date?->format('M Y') }} – {{ $experience->is_current ? 'Present' : $experience->end_date?->format('M Y') }}</div>
                @if ($experience->description)<div>{!! nl2br(e($experience->description)) !!}</div>@endif
            </div>
        @endforeach
    @endif

    @if (in_array('education', $sections) && $candidate->educations->isNotEmpty())
        <h2>Education</h2>
        @foreach ($candidate->educations as $education)
            <div class="item"><strong>{{ $education->degree }}</strong>, {{ $education->school }}
                <div class="muted">{{ $education->start_date?->format('Y') }} – {{ $education->end_date?->format('Y') }}</div>
            </div>
        @endforeach
    @endif

    @if (in_array('skills', $sections) && $candidate->skills->isNotEmpty())
        <h2>Skills</h2>
        @foreach ($candidate->skills as $skill)<span class="skill">{{ $skill->name }}</span>@endforeach
    @endif

    @if (in_array('languages', $sections) && filled($candidate->languages))
        <h2>Languages</h2>
        <div>{{ is_array($candidate->languages) ? implode(', ', $candidate->languages) : $candidate->languages }}</div>
    @endif
</body>
</html>
