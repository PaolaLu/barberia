<x-layouts.panel title="Nueva barbería">
    <form method="POST" action="{{ route('admin.barbershops.store') }}" class="space-y-6">
        @csrf

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Barbería</h2>

            <x-input name="name" label="Nombre" required autofocus maxlength="100" data-slug-source />

            <x-input name="slug" label="Dirección web" maxlength="60" autocapitalize="none" autocorrect="off" spellcheck="false"
                data-slug-target :hint="'Queda así: '.url('/').'/dirección. Si la dejás vacía, se arma sola con el nombre.'" />

            <x-input name="primary_color" type="color" label="Color principal" value="#C8102E" class="h-12 cursor-pointer" />
        </section>

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Dueño</h2>
                <p class="mt-1 text-sm text-zinc-500">Le mandamos un email para que cree su contraseña.</p>
            </div>

            <x-input name="owner_name" label="Nombre y apellido" required maxlength="100" autocomplete="off" />

            <x-input name="owner_email" type="email" label="Email" required maxlength="255" inputmode="email" autocomplete="off" />
        </section>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <x-button>Crear barbería</x-button>
            <x-button variant="link" :href="route('admin.home')" class="self-center">Cancelar</x-button>
        </div>
    </form>
</x-layouts.panel>
