@props([
    'name',
    'label' => null,
    'options' => [],   // [valor => texto]
    'value' => null,
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $current = (string) old($name, $value);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-zinc-800">{{ $label }}</label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-lg border bg-white px-3.5 py-3 text-base text-zinc-900 shadow-xs',
            'focus:outline-none focus:ring-2 focus:ring-offset-1',
            'border-zinc-300 focus:border-zinc-900 focus:ring-zinc-900' => ! $error,
            'border-red-500 focus:border-red-600 focus:ring-red-600' => $error,
        ]) }}
    >
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-sm text-zinc-500">{{ $hint }}</p>
    @endif
</div>
