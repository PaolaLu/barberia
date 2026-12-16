@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-100 font-sans text-zinc-900 antialiased">
    <main class="flex min-h-screen flex-col items-center justify-start px-4 py-10 sm:justify-center">
        <div class="w-full max-w-sm">
            <p class="mb-6 text-center text-lg font-bold tracking-tight">{{ config('app.name') }}</p>

            <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
                <h1 class="text-xl font-semibold">{{ $title }}</h1>

                <div class="mt-6">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </main>
</body>
</html>
