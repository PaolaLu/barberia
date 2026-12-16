@props([
    'name',
    'label' => null,
    'value' => null,
    'hint' => null,
    'rows' => 4,
])

@php
    $id = $attributes->get('id', $name);
    // También muestra errores de cada renglón (ej. "opening_hours_text.3").
    $error = $errors->first($name) ?: $errors->first($name.'.*');
    $current = old($name, $value);
    $current = is_array($current) ? implode("\n", $current) : $current;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-zinc-800">{{ $label }}</label>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-lg border bg-white px-3.5 py-3 text-base text-zinc-900 shadow-xs',
            'placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-offset-1',
            'border-zinc-300 focus:border-zinc-900 focus:ring-zinc-900' => ! $error,
            'border-red-500 focus:border-red-600 focus:ring-red-600' => $error,
        ]) }}
    >{{ $current }}</textarea>

    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-sm text-zinc-500">{{ $hint }}</p>
    @endif
</div>
