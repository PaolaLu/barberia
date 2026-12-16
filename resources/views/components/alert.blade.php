@props(['type' => 'success'])

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class([
    'rounded-lg border px-4 py-3 text-sm',
    'border-green-200 bg-green-50 text-green-800' => $type === 'success',
    'border-red-200 bg-red-50 text-red-800' => $type === 'error',
    'border-amber-300 bg-amber-50 text-amber-900' => $type === 'warning',
]) }}>
    {{ $slot }}
</div>
