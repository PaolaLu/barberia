@php
    use App\Models\BarberSchedule;

    // Con error de validación se muestra lo que se mandó; si no, lo guardado.
    $fromOld = session()->hasOldInput('days');
    $saved = $barber->schedules->groupBy('weekday');
    $week = collect(BarberSchedule::DAYS)->map(fn ($label, $day) => $fromOld
        ? ['active' => (bool) old("days.$day.active"), 'slots' => old("days.$day.slots", [])]
        : ['active' => $saved->has($day), 'slots' => $saved->get($day, collect())->map(fn ($s) => ['start' => $s->start, 'end' => $s->end])->all()]);
@endphp

<x-layouts.panel :title="'Horario de '.$barber->name">
    <form method="POST" action="{{ route('panel.barbers.schedule.update', $barber) }}" data-schedule class="max-w-2xl space-y-3">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-alert type="error">Revisá los días marcados en rojo.</x-alert>
        @endif

        <p class="text-sm text-zinc-600">Para el descanso (por ejemplo, el almuerzo), cargá dos horarios en el mismo día: 9 a 13 y 14 a 20.</p>

        @foreach (BarberSchedule::DAYS as $day => $label)
            @php
                $active = $week[$day]['active'];
                $dayError = $errors->first("days.$day") ?: $errors->first("days.$day.slots");
                $hasErrors = $dayError || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, "days.$day."));
            @endphp

            <section data-day="{{ $day }}" data-label="{{ $label }}"
                @class(['rounded-2xl bg-white p-4 shadow-sm sm:p-5', 'ring-2 ring-red-500' => $hasErrors])>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">{{ $label }}</h2>

                    <label class="flex items-center gap-2 py-1 text-sm font-medium text-zinc-800">
                        <input type="hidden" name="days[{{ $day }}][active]" value="0">
                        <input type="checkbox" name="days[{{ $day }}][active]" value="1" data-day-toggle class="size-6 rounded border-zinc-300" @checked($active)>
                        Atiende
                    </label>
                </div>

                <p data-day-off class="mt-1 text-sm text-zinc-500" @if ($active) hidden @endif>No atiende (franco).</p>

                <div data-day-body class="mt-3 space-y-3" @unless ($active) hidden @endunless>
                    <div data-slots class="space-y-3">
                        @foreach ($week[$day]['slots'] as $i => $slot)
                            @include('panel.barbers.partials.schedule-slot', [
                                'day' => $day, 'index' => $i,
                                'start' => $slot['start'] ?? '', 'end' => $slot['end'] ?? '',
                                'error' => $errors->first("days.$day.slots.$i.start") ?: $errors->first("days.$day.slots.$i.end"),
                            ])
                        @endforeach
                    </div>

                    <button type="button" data-add-slot class="text-sm font-semibold text-zinc-900 underline underline-offset-4"
                        @if (count($week[$day]['slots']) >= BarberSchedule::MAX_SLOTS) hidden @endif>+ Agregar horario</button>

                    <div class="flex flex-wrap gap-2 border-t border-zinc-100 pt-3">
                        @if ($day <= 5)
                            <button type="button" data-copy="weekdays" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">Copiar a lunes a viernes</button>
                        @endif
                        <button type="button" data-copy="all" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">Copiar a todos los días</button>
                    </div>
                </div>

                @if ($dayError)
                    <p class="mt-2 text-sm text-red-600">{{ $dayError }}</p>
                @endif
            </section>
        @endforeach

        <template data-slot-template>
            @include('panel.barbers.partials.schedule-slot', ['day' => '__DAY__', 'index' => '__INDEX__', 'start' => '', 'end' => ''])
        </template>

        {{-- Guardar siempre a mano en el celular. --}}
        <div class="sticky bottom-0 -mx-4 border-t border-zinc-200 bg-zinc-100/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-xl sm:border">
            <p data-copy-status aria-live="polite" class="mb-2 text-sm font-medium text-green-700 empty:hidden"></p>
            <div class="flex items-center gap-4">
                <x-button class="flex-1 sm:flex-none">Guardar horario</x-button>
                <x-button variant="link" :full="false" :href="route('panel.barbers.index')">Cancelar</x-button>
            </div>
        </div>
    </form>
</x-layouts.panel>
