<x-layouts.panel title="Configuración">
    <x-settings-nav />

    <div class="max-w-2xl">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row">
            <x-button :href="route('panel.barbers.create')">Nuevo barbero</x-button>

            @unless ($ownerIsBarber)
                <form method="POST" action="{{ route('panel.barbers.add-me') }}">
                    @csrf
                    <x-button variant="secondary" class="w-full sm:w-auto">Yo también atiendo</x-button>
                </form>
            @endunless
        </div>

        @if ($barbers->isEmpty())
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-zinc-700">Todavía no cargaste barberos. Sumá a tu equipo, o tocá "Yo también atiendo" si cortás vos.</p>
            </div>
        @else
            <p class="mb-3 text-sm text-zinc-500">Tus clientes ven a los barberos activos en este orden. Usá las flechas para ordenarlos.</p>

            <ul class="space-y-3">
                @foreach ($barbers as $barber)
                    <li @class(['rounded-2xl bg-white p-4 shadow-sm sm:p-5', 'opacity-60' => ! $barber->is_active])>
                        <div class="flex items-start gap-3">
                            <div class="flex shrink-0 flex-col gap-1">
                                @foreach (['up' => ['↑', 'Subir', $loop->first], 'down' => ['↓', 'Bajar', $loop->last]] as $direction => [$arrow, $label, $disabled])
                                    <form method="POST" action="{{ route('panel.barbers.move', $barber) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="direction" value="{{ $direction }}">
                                        <button type="submit" aria-label="{{ $label }} {{ $barber->name }}" @disabled($disabled)
                                            class="flex size-10 items-center justify-center rounded-lg border border-zinc-300 bg-white text-lg font-semibold text-zinc-700 hover:bg-zinc-50 disabled:opacity-30">
                                            {{ $arrow }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>

                            @if ($barber->photo_url)
                                <img src="{{ $barber->photo_url }}" alt="" class="size-14 shrink-0 rounded-full object-cover">
                            @else
                                <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xl font-semibold text-zinc-600">{{ $barber->initial }}</span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="font-semibold">{{ $barber->name }}</p>
                                    @if ($barber->isOwner())
                                        <span class="rounded-full bg-zinc-900 px-2.5 py-0.5 text-xs font-semibold text-white">Vos</span>
                                    @endif
                                    @unless ($barber->is_active)
                                        <span class="rounded-full bg-zinc-200 px-2.5 py-0.5 text-xs font-semibold text-zinc-700">Inactivo</span>
                                    @endunless
                                </div>

                                <p class="mt-1 text-sm text-zinc-600">
                                    {{ $barber->services->pluck('name')->join(', ') ?: 'Sin servicios' }}
                                </p>

                                @if ($barber->hasPendingInvitation())
                                    <p class="mt-1 text-sm font-medium text-amber-700">Todavía no creó su contraseña.</p>
                                @elseif (! $barber->user_id)
                                    <p class="mt-1 text-sm text-zinc-500">Sin acceso al panel.</p>
                                @endif

                                @if ($barber->is_active && $barber->schedules_count === 0)
                                    <p class="mt-1 text-sm font-medium text-amber-700">Sin horario: no va a tener turnos.</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-button variant="secondary" :full="false" :href="route('panel.barbers.edit', $barber)">Editar</x-button>
                            <x-button variant="secondary" :full="false" :href="route('panel.barbers.schedule.edit', $barber)">Horario</x-button>

                            <form method="POST" action="{{ route('panel.barbers.status', $barber) }}">
                                @csrf
                                @method('PATCH')
                                <x-button variant="secondary" :full="false">{{ $barber->is_active ? 'Desactivar' : 'Activar' }}</x-button>
                            </form>

                            @if ($barber->hasPendingInvitation())
                                <form method="POST" action="{{ route('panel.barbers.invitation', $barber) }}">
                                    @csrf
                                    <x-button variant="secondary" :full="false">Reenviar invitación</x-button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.panel>
