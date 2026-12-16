<x-layouts.panel title="Bloqueos">
    <div class="max-w-2xl space-y-4">
        @if ($affected = session('affected'))
            <x-alert type="warning">
                <p class="font-semibold">Hay {{ count($affected) }} {{ count($affected) === 1 ? 'turno' : 'turnos' }} en ese período. No se cancelan solos: avisales.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($affected as $appointment)
                        <li>{{ $appointment['when'] }} · {{ $appointment['customer'] }} · {{ $appointment['barber'] }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @can('create', App\Models\TimeOff::class)
            <x-button :href="route('panel.time-offs.create')">Nuevo bloqueo</x-button>
        @else
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-zinc-700">Para bloquear tu agenda, pedile a la barbería que te cargue como barbero.</p>
            </div>
        @endcan

        <p class="text-sm text-zinc-500">
            {{ $showPast ? 'Últimos bloqueos que ya terminaron.' : 'Vacaciones, feriados o imprevistos: en esos horarios no se van a ofrecer turnos.' }}
        </p>

        @if ($timeOffs->isEmpty())
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-zinc-700">{{ $showPast ? 'No hay bloqueos pasados.' : 'No hay bloqueos próximos.' }}</p>
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($timeOffs as $timeOff)
                    <li class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p class="font-semibold">{{ $timeOff->who_label }}</p>
                            @if ($timeOff->isForWholeBarbershop())
                                <span class="rounded-full bg-zinc-900 px-2.5 py-0.5 text-xs font-semibold text-white">Feriado / cierre</span>
                            @endif
                            @if ($timeOff->isCurrent())
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">En curso</span>
                            @endif
                        </div>

                        <p class="mt-1 text-zinc-800">{{ $timeOff->period_label }}</p>

                        @if ($timeOff->reason)
                            <p class="mt-1 text-sm text-zinc-500">{{ $timeOff->reason }}</p>
                        @endif

                        @can('delete', $timeOff)
                            <form method="POST" action="{{ route('panel.time-offs.destroy', $timeOff) }}" class="mt-3"
                                data-confirm="¿Borrar este bloqueo? En ese horario se van a volver a ofrecer turnos.">
                                @csrf
                                @method('DELETE')
                                <x-button variant="secondary" :full="false">Borrar</x-button>
                            </form>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif

        <x-button variant="link" :href="$showPast ? route('panel.time-offs.index') : route('panel.time-offs.index', ['pasados' => 1])">
            {{ $showPast ? 'Ver próximos' : 'Ver pasados' }}
        </x-button>
    </div>
</x-layouts.panel>
