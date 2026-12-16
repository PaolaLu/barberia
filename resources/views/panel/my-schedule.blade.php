<x-layouts.panel title="Mi horario">
    <div class="max-w-2xl space-y-3">
        @if (! $barber)
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-zinc-700">Todavía no tenés horario cargado. Pedíselo a la barbería.</p>
            </div>
        @else
            <ul class="divide-y divide-zinc-100 rounded-2xl bg-white px-5 shadow-sm">
                @foreach ($barber->weekSummary() as $day => $summary)
                    <li class="flex items-baseline justify-between gap-4 py-3.5">
                        <span class="font-semibold">{{ App\Models\BarberSchedule::DAYS[$day] }}</span>
                        <span @class(['text-right', 'text-zinc-800' => $summary, 'text-zinc-400' => ! $summary])>{{ $summary ?? 'No atiende' }}</span>
                    </li>
                @endforeach
            </ul>

            <p class="text-sm text-zinc-500">Si necesitás un cambio, pedíselo a la barbería.</p>
        @endif

        <x-button variant="link" :href="route('panel.home')">Volver al inicio</x-button>
    </div>
</x-layouts.panel>
