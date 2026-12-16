{{-- Pestañas de la configuración de la barbería (solo dueño). --}}
@php
    $tabs = [
        ['route' => 'panel.settings', 'label' => 'Datos', 'active' => request()->routeIs('panel.settings', 'panel.settings.update')],
        ['route' => 'panel.settings.rules', 'label' => 'Reglas de reserva', 'active' => request()->routeIs('panel.settings.rules*')],
        ['route' => 'panel.services.index', 'label' => 'Servicios', 'active' => request()->routeIs('panel.services.*')],
    ];
@endphp

<nav aria-label="Configuración" class="-mx-4 mb-5 overflow-x-auto px-4">
    <ul class="flex min-w-max gap-2">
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
