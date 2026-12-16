<x-layouts.panel title="Configuración">
    <x-settings-nav />

    <div class="max-w-2xl">
        <div class="mb-4">
            <x-button :href="route('panel.services.create')">Nuevo servicio</x-button>
        </div>

        @if ($services->isEmpty())
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-zinc-700">Todavía no cargaste servicios. Creá el primero (por ejemplo, "Corte").</p>
            </div>
        @else
            <p class="mb-3 text-sm text-zinc-500">Tus clientes ven los servicios activos en este orden. Usá las flechas para ordenarlos.</p>

            <ul class="space-y-3">
                @foreach ($services as $service)
                    <li @class(['rounded-2xl bg-white p-4 shadow-sm sm:p-5', 'opacity-60' => ! $service->is_active])>
                        <div class="flex items-start gap-3">
                            <div class="flex shrink-0 flex-col gap-1">
                                @foreach (['up' => ['↑', 'Subir', $loop->first], 'down' => ['↓', 'Bajar', $loop->last]] as $direction => [$arrow, $label, $disabled])
                                    <form method="POST" action="{{ route('panel.services.move', $service) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="direction" value="{{ $direction }}">
                                        <button type="submit" aria-label="{{ $label }} {{ $service->name }}" @disabled($disabled)
                                            class="flex size-10 items-center justify-center rounded-lg border border-zinc-300 bg-white text-lg font-semibold text-zinc-700 hover:bg-zinc-50 disabled:opacity-30">
                                            {{ $arrow }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold">{{ $service->name }}</p>
                                    @unless ($service->is_active)
                                        <span class="shrink-0 rounded-full bg-zinc-200 px-2.5 py-1 text-xs font-semibold text-zinc-700">Inactivo</span>
                                    @endunless
                                </div>
                                <p class="text-sm text-zinc-600">{{ $service->duration_label }} · {{ $service->price_label }}</p>
                                @if ($service->description)
                                    <p class="mt-1 text-sm text-zinc-500">{{ $service->description }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-button variant="secondary" :full="false" :href="route('panel.services.edit', $service)">Editar</x-button>

                                    <form method="POST" action="{{ route('panel.services.status', $service) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-button variant="secondary" :full="false">
                                            {{ $service->is_active ? 'Desactivar' : 'Activar' }}
                                        </x-button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.panel>
