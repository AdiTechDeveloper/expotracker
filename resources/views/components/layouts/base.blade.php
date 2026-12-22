@props(['title' => null, 'bodyClass' => 'bg-slate-50'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#312e81">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('theaditech_favicon.png') }}" sizes="1080x1080">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('expotrack.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col font-sans text-slate-800 antialiased {{ $bodyClass }}">
    {{ $slot }}
    <footer class="mt-auto border-t border-slate-200 bg-white px-4 py-1.5">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-2 gap-y-1 text-sm text-slate-500">
            <span>Powered by </span> &nbsp;
            <a href="https://theaditech.com" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 rounded-md font-medium text-slate-700 hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500"
               aria-label="Visit The AdiTech website">
                <img src="{{ asset('theaditech_logo.svg') }}" alt="The AdiTech" class="h-10 w-auto max-w-40 object-contain" style="max-height: 2.5rem; max-width: 10rem; width: auto; height: auto;">
            </a>
        </div>
    </footer>
</body>
</html>
