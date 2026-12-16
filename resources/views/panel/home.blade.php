<x-layouts.panel title="Inicio">
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-zinc-700">¡Hola, {{ auth()->user()->name }}! Acá vas a ver la agenda del día.</p>

        @can('manage-barbershop')
            <div class="mt-4">
                <x-button variant="secondary" :href="route('panel.settings')">Configuración de la barbería</x-button>
            </div>
        @endcan
    </div>
</x-layouts.panel>
