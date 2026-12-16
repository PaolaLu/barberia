@props([
    'name',
    'label' => null,
    'hint' => null,
    'accept' => 'image/jpeg,image/png,image/webp',
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-zinc-800">{{ $label }}</label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-lg border bg-white text-sm text-zinc-700',
            'file:mr-3 file:cursor-pointer file:border-0 file:bg-zinc-900 file:px-4 file:py-3 file:font-semibold file:text-white hover:file:bg-zinc-800',
            'border-zinc-300' => ! $error,
            'border-red-500' => $error,
        ]) }}
    >

    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-sm text-zinc-500">{{ $hint }}</p>
    @endif
</div>
