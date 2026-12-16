<x-layouts.panel title="Inicio">
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <p class="text-zinc-700">¡Hola, {{ auth()->user()->name }}! Acá vas a ver la agenda del día.</p>

        @can('manage-barbershop')
            <div class="mt-4">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <x-button variant="secondary" :href="route('panel.settings')">Configuración de la barbería</x-button>
                    <x-button variant="secondary" :href="route('panel.services.index')">Servicios</x-button>
                    <x-button variant="secondary" :href="route('panel.barbers.index')">Barberos</x-button>
                    <x-button variant="secondary" :href="route('panel.time-offs.index')">Bloqueos</x-button>
                </div>
            </div>
        @endcan

        @if (auth()->user()->hasRole(App\Enums\UserRole::Barber))
            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                <x-button variant="secondary" :href="route('panel.my-schedule')">Mi horario</x-button>
                <x-button variant="secondary" :href="route('panel.time-offs.index')">Bloqueos</x-button>
            </div>
        @endif
    </div>
</x-layouts.panel>
