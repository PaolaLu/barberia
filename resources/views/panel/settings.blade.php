<x-layouts.panel title="Configuración">
    <x-settings-nav />

    <form method="POST" action="{{ route('panel.settings.update') }}" enctype="multipart/form-data" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-alert type="error">Revisá los campos marcados en rojo.</x-alert>
        @endif

        {{-- Datos --}}
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Datos</h2>

            <x-input name="name" label="Nombre" :value="$barbershop->name" required maxlength="100" />

            <div class="space-y-1.5">
                <p class="text-sm font-medium text-zinc-800">Dirección web</p>
                <p class="break-all rounded-lg bg-zinc-100 px-3.5 py-3 text-base text-zinc-700">{{ url('/'.$barbershop->slug) }}</p>
                <p class="text-sm text-zinc-500">Para cambiarla, contactanos.</p>
            </div>

            <x-textarea name="description" label="Descripción" :value="$barbershop->description" rows="4" maxlength="1000"
                hint="Contá en pocas palabras qué hace especial a tu barbería. Se ve en tu sitio." />
        </section>

        {{-- Contacto --}}
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Contacto y ubicación</h2>

            <x-input name="whatsapp" label="WhatsApp" :value="$barbershop->whatsapp" inputmode="tel" autocomplete="off"
                hint="Con código de país, sin el 0 ni el 15. Ej.: 5491122334455" />

            <x-input name="phone" label="Teléfono (opcional)" :value="$barbershop->phone" inputmode="tel" />

            <x-input name="email" type="email" label="Email" :value="$barbershop->email" inputmode="email" />

            <x-input name="address" label="Dirección" :value="$barbershop->address" maxlength="150" placeholder="Av. Corrientes 1234" />

            <x-input name="city" label="Ciudad" :value="$barbershop->city" maxlength="80" />

            <x-input name="maps_url" type="url" label="Link de Google Maps" :value="$barbershop->maps_url" inputmode="url"
                hint="En Google Maps: Compartir → Copiar vínculo." />
        </section>

        {{-- Redes --}}
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Redes</h2>

            <x-input name="instagram_url" label="Instagram" :value="$barbershop->instagram_url" autocapitalize="none" placeholder="@tubarberia" />

            <x-input name="facebook_url" type="url" label="Facebook" :value="$barbershop->facebook_url" inputmode="url" placeholder="https://facebook.com/tubarberia" />
        </section>

        {{-- Horarios --}}
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Horarios</h2>
                <p class="mt-1 text-sm text-zinc-500">Solo se muestran en tu sitio. Los turnos se calculan con el horario de cada barbero.</p>
            </div>

            <x-textarea name="opening_hours_text" label="Horarios de atención" :value="$barbershop->opening_hours_text" rows="4"
                placeholder="Lun a Vie: 10 a 20 h&#10;Sáb: 9 a 14 h" hint="Un renglón por línea (hasta 10)." />
        </section>

        {{-- Imagen --}}
        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold">Imagen</h2>

            <x-input name="primary_color" type="color" label="Color principal" :value="$barbershop->primary_color" class="h-12 cursor-pointer" />

            <div class="space-y-3">
                @if ($barbershop->logo_url)
                    <img src="{{ $barbershop->logo_url }}" alt="Logo actual" class="size-24 rounded-xl border border-zinc-200 bg-zinc-50 object-contain">
                @endif

                <x-file name="logo" label="Logo" hint="JPG, PNG o WebP, hasta 2 MB. Mejor cuadrado." />

                @if ($barbershop->logo_url)
                    <label class="flex items-center gap-2 text-sm text-zinc-700">
                        <input type="checkbox" name="remove_logo" value="1" class="size-5 rounded border-zinc-300" @checked(old('remove_logo'))>
                        Quitar logo
                    </label>
                @endif
            </div>

            <div class="space-y-3">
                @if ($barbershop->cover_url)
                    <img src="{{ $barbershop->cover_url }}" alt="Portada actual" class="aspect-[16/6] w-full rounded-xl border border-zinc-200 object-cover">
                @endif

                <x-file name="cover" label="Portada" hint="JPG, PNG o WebP, hasta 2 MB. Mejor horizontal." />

                @if ($barbershop->cover_url)
                    <label class="flex items-center gap-2 text-sm text-zinc-700">
                        <input type="checkbox" name="remove_cover" value="1" class="size-5 rounded border-zinc-300" @checked(old('remove_cover'))>
                        Quitar portada
                    </label>
                @endif
            </div>
        </section>

        <div class="flex flex-col gap-3 pb-6 sm:flex-row sm:items-center">
            <x-button>Guardar</x-button>
            <x-button variant="link" :href="route('panel.home')" class="self-center">Volver</x-button>
        </div>
    </form>
</x-layouts.panel>
