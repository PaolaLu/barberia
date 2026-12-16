@php
    $selected = collect(old('services', $barber->exists ? $barber->services->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp

<x-layouts.panel :title="$barber->exists ? 'Editar barbero' : 'Nuevo barbero'">
    <form method="POST" enctype="multipart/form-data"
        action="{{ $barber->exists ? route('panel.barbers.update', $barber) : route('panel.barbers.store') }}"
        class="max-w-2xl space-y-6">
        @csrf
        @if ($barber->exists)
            @method('PUT')
        @endif

        @if ($errors->any())
            <x-alert type="error">Revisá los campos marcados en rojo.</x-alert>
        @endif

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <x-input name="name" label="Nombre" :value="$barber->name" required maxlength="80" placeholder="Lucas Fernández" />

            @if ($barber->isOwner())
                <p class="rounded-lg bg-zinc-100 px-3.5 py-3 text-sm text-zinc-700">Es tu ficha de barbero: entrás con tu usuario de dueño.</p>
            @elseif ($barber->user)
                <div class="space-y-1.5">
                    <p class="text-sm font-medium text-zinc-800">Email</p>
                    <p class="break-all rounded-lg bg-zinc-100 px-3.5 py-3 text-base text-zinc-700">{{ $barber->user->email }}</p>
                    <p class="text-sm text-zinc-500">Con este email entra al panel. Por ahora no se puede cambiar.</p>
                </div>
            @else
                <x-input name="email" type="email" label="Email (opcional)" inputmode="email" autocomplete="off" maxlength="255"
                    hint="Si lo cargás, le llega un email para crear su contraseña y ver su agenda desde el celular." />
            @endif

            <x-textarea name="bio" label="Presentación (opcional)" :value="$barber->bio" rows="2" maxlength="255"
                hint="Una línea para tus clientes. Ej.: Especialista en fades y barba." />
        </section>

        <section class="space-y-3 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Foto</h2>

            @if ($barber->photo_url)
                <img src="{{ $barber->photo_url }}" alt="Foto actual" class="size-24 rounded-full object-cover">
            @endif

            <x-file name="photo" label="Foto" hint="JPG, PNG o WebP, hasta 2 MB. Mejor cuadrada, de frente." />

            @if ($barber->photo_url)
                <label class="flex items-center gap-2 text-sm text-zinc-700">
                    <input type="checkbox" name="remove_photo" value="1" class="size-5 rounded border-zinc-300" @checked(old('remove_photo'))>
                    Quitar foto
                </label>
            @endif
        </section>

        <section class="space-y-3 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Servicios que hace</h2>
                <p class="mt-1 text-sm text-zinc-500">Solo se lo va a ofrecer para estos servicios.</p>
            </div>

            @if ($services->isEmpty())
                <p class="text-sm text-zinc-700">Primero cargá tus servicios en <a href="{{ route('panel.services.index') }}" class="font-semibold underline">Servicios</a>.</p>
            @else
                <div class="divide-y divide-zinc-100">
                    @foreach ($services as $service)
                        <label class="flex items-center gap-3 py-3">
                            <input type="checkbox" name="services[]" value="{{ $service->id }}" class="size-5 shrink-0 rounded border-zinc-300"
                                @checked($selected->contains($service->id))>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium">{{ $service->name }}</span>
                                <span class="block text-sm text-zinc-500">
                                    {{ $service->duration_label }} · {{ $service->price_label }}@unless ($service->is_active) · Inactivo @endunless
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            @php($servicesError = $errors->first('services') ?: $errors->first('services.*'))
            @if ($servicesError)
                <p class="text-sm text-red-600">{{ $servicesError }}</p>
            @endif
        </section>

        <div class="flex flex-col gap-3 pb-6 sm:flex-row sm:items-center">
            <x-button>{{ $barber->exists ? 'Guardar' : 'Crear barbero' }}</x-button>
            <x-button variant="link" :href="route('panel.barbers.index')" class="self-center">Cancelar</x-button>
        </div>
    </form>
</x-layouts.panel>
