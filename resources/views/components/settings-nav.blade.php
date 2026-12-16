{{-- Pestañas de la configuración de la barbería (solo dueño). --}}
@php
    $tabs = [
        ['route' => 'panel.settings', 'label' => 'Datos', 'active' => request()->routeIs('panel.settings', 'panel.settings.update')],
        ['route' => 'panel.settings.rules', 'label' => 'Reglas de reserva', 'active' => request()->routeIs('panel.settings.rules*')],
        ['route' => 'panel.services.index', 'label' => 'Servicios', 'active' => request()->routeIs('panel.services.*')],
        ['route' => 'panel.barbers.index', 'label' => 'Barberos', 'active' => request()->routeIs('panel.barbers.*')],
    ];
@endphp

{{-- En celular las pestañas bajan de línea (no scroll): así siempre se ve la activa. --}}
<nav aria-label="Configuración" class="mb-5">
    <ul class="flex flex-wrap gap-2">
        @foreach ($tabs as $tab)
            <li>
                <a href="{{ route($tab['route']) }}"
                    @if ($tab['active']) aria-current="page" @endif
                    @class([
                        'block rounded-full px-4 py-2 text-sm font-semibold',
                        'bg-zinc-900 text-white' => $tab['active'],
                        'bg-white text-zinc-700 shadow-sm hover:bg-zinc-50' => ! $tab['active'],
                    ])>{{ $tab['label'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
