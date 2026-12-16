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
    <header class="sticky top-0 z-10 border-b border-zinc-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
                <p class="truncate font-semibold">{{ auth()->user()->barbershop?->name ?? config('app.name') }}</p>
                <p class="truncate text-sm text-zinc-500">
                    {{ auth()->user()->name }} · {{ auth()->user()->role->label() }}
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button variant="secondary" :full="false">Salir</x-button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6">
        <h1 class="mb-4 text-2xl font-semibold">{{ $title }}</h1>

        @if (session('status'))
            <x-alert class="mb-4">{{ session('status') }}</x-alert>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
