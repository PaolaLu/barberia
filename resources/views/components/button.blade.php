@props([
    'variant' => 'primary',
    'type' => 'submit',
    'href' => null,
    // En celular ocupa todo el ancho (más fácil de tocar). false = ancho del texto.
    'full' => true,
])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-base font-semibold',
        'transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60',
        $full && $variant !== 'link' ? 'w-full sm:w-auto' : 'w-auto',
        match ($variant) {
            'secondary' => 'border border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-50 focus:ring-zinc-900',
            'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-600',
            'link' => 'px-0 py-0 font-medium text-zinc-700 underline underline-offset-4 hover:text-zinc-900 focus:ring-zinc-900',
            default => 'bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
