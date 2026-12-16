<x-layouts.panel :title="$service->exists ? 'Editar servicio' : 'Nuevo servicio'">
    <form method="POST"
        action="{{ $service->exists ? route('panel.services.update', $service) : route('panel.services.store') }}"
        class="max-w-2xl space-y-6">
        @csrf
        @if ($service->exists)
            @method('PUT')
        @endif

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <x-input name="name" label="Nombre" :value="$service->name" required maxlength="80" placeholder="Corte + barba" :autofocus="! $service->exists" />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="duration_minutes" type="number" label="Duración (minutos)" :value="$service->duration_minutes"
                    required min="15" max="240" step="5" inputmode="numeric" hint="Entre 15 y 240, de a 5." />

                {{-- Texto (no "number"): así un "12500,50" llega al servidor y se explica el error. --}}
                <x-input name="price" type="text" label="Precio ($)" :value="$service->price"
                    required maxlength="12" inputmode="numeric" autocomplete="off" hint="En pesos, sin centavos. Ej.: 12500" />
            </div>

            <x-textarea name="description" label="Descripción (opcional)" :value="$service->description" rows="3" maxlength="255"
                hint="Una línea que ayude a elegir. Ej.: Incluye lavado y peinado." />
        </section>

        <div class="flex flex-col gap-3 pb-6 sm:flex-row sm:items-center">
            <x-button>{{ $service->exists ? 'Guardar' : 'Crear servicio' }}</x-button>
            <x-button variant="link" :href="route('panel.services.index')" class="self-center">Cancelar</x-button>
        </div>
    </form>
</x-layouts.panel>
