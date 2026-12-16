@php
    $user = auth()->user();
    $home = match (true) {
        $user === null => route('login'),
        $user->isSuperadmin() => route('admin.home'),
        default => route('panel.home'),
    };
@endphp

<x-layouts.auth title="Sin permiso">
    <p class="text-zinc-700">No tenés permiso para ver esta página.</p>

    <div class="mt-6">
        <x-button :href="$home" class="sm:w-full">{{ $user ? 'Volver al inicio' : 'Ir a ingresar' }}</x-button>
    </div>
</x-layouts.auth>
