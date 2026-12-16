@php
    $today = now()->toDateString();
    $allDay = (bool) old('all_day', true);
@endphp

<x-layouts.panel title="Nuevo bloqueo">
    <form method="POST" action="{{ route('panel.time-offs.store') }}" class="max-w-2xl space-y-6">
        @csrf

        @if ($errors->any())
            <x-alert type="error">Revisá los campos marcados en rojo.</x-alert>
        @endif

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            @if ($isOwner)
                <x-select name="barber_id" label="¿A quién?"
                    :options="['' => 'Toda la barbería (feriado o cierre)'] + $barbers->mapWithKeys(fn ($b) => [$b->id => $b->name.($b->is_active ? '' : ' (inactivo)')])->all()" />
            @endif

            <label class="flex items-center gap-3 text-base font-medium text-zinc-800">
                <input type="hidden" name="all_day" value="0">
                <input type="checkbox" name="all_day" value="1" data-all-day class="size-6 rounded border-zinc-300" @checked($allDay)>
                Todo el día
            </label>

            <div class="grid grid-cols-2 gap-3">
                <x-input name="start_date" type="date" label="Desde el día" :value="$today" :min="$today" required />
                <x-input name="end_date" type="date" label="Hasta el día" :value="$today" :min="$today" required />

                <div data-time-field @if ($allDay) hidden @endif>
                    <x-input name="start_time" type="time" step="300" label="Desde la hora" />
                </div>
                <div data-time-field @if ($allDay) hidden @endif>
                    <x-input name="end_time" type="time" step="300" label="Hasta la hora" />
                </div>
            </div>
            <p class="text-sm text-zinc-500">Para varios días seguidos (por ejemplo, vacaciones), elegí el primero y el último.</p>

            <div class="space-y-2">
                <x-input name="reason" label="Motivo (opcional)" maxlength="100" placeholder="Vacaciones" />
                <div class="flex flex-wrap gap-2">
                    @foreach (['Vacaciones', 'Feriado', 'Médico', 'Trámite'] as $reason)
                        <button type="button" data-reason="{{ $reason }}"
                            class="rounded-full border border-zinc-300 px-3 py-1.5 text-sm text-zinc-700 hover:bg-zinc-50">{{ $reason }}</button>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="flex items-center gap-4 pb-6">
            <x-button class="flex-1 sm:flex-none">Guardar bloqueo</x-button>
            <x-button variant="link" :full="false" :href="route('panel.time-offs.index')">Cancelar</x-button>
        </div>
    </form>
</x-layouts.panel>
