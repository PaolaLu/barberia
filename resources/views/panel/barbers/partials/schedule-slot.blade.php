{{-- Un tramo del horario: Desde / Hasta / Quitar. También se usa como <template> para el JS. --}}
@php($error = $error ?? null)
<div data-slot class="space-y-1">
    <div class="flex items-end gap-2">
        <label class="min-w-0 flex-1 space-y-1">
            <span class="block text-xs font-medium text-zinc-600">Desde</span>
            <input type="time" step="300" name="days[{{ $day }}][slots][{{ $index }}][start]" value="{{ $start }}" data-start
                @class(['block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900',
                    'border-zinc-300' => ! $error, 'border-red-500' => $error])>
        </label>
        <label class="min-w-0 flex-1 space-y-1">
            <span class="block text-xs font-medium text-zinc-600">Hasta</span>
            <input type="time" step="300" name="days[{{ $day }}][slots][{{ $index }}][end]" value="{{ $end }}" data-end
                @class(['block w-full rounded-lg border bg-white px-3 py-2.5 text-base text-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900',
                    'border-zinc-300' => ! $error, 'border-red-500' => $error])>
        </label>
        <button type="button" data-remove-slot aria-label="Quitar este horario"
            class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-zinc-300 bg-white text-xl text-zinc-600 hover:bg-zinc-50">✕</button>
    </div>
    @if ($error)
        <p class="text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
