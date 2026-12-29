<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ isset($title) ? $title.' - ' : '' }}{{ $heading ?? 'Careers at' }} {{ $company }}</title>
    @filamentStyles
    @vite('resources/css/filament/admin/theme.css')
</head>
<body class="fi-body min-h-screen bg-gray-50 text-gray-950">
    <header class="bg-primary-600 text-white">
        <div class="mx-auto flex max-w-3xl items-center gap-4 px-4 py-6">
            @if (filled($theme['logo'] ?? null))
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($theme['logo']) }}" alt="{{ $company }}" class="h-12 w-auto rounded bg-white p-1">
            @endif
            <div class="text-xl font-semibold">{{ $heading ?? 'Careers at' }} {{ $company }}</div>
            @if (filled($theme['website'] ?? null))
                <a href="{{ $theme['website'] }}" target="_blank" rel="noopener" class="ms-auto text-sm underline">Our website</a>
            @endif
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-8">{{ $slot }}</main>
    @filamentScripts
</body>
</html>
