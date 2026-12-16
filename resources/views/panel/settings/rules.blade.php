<x-layouts.panel title="Configuración">
    <x-settings-nav />

    <form method="POST" action="{{ route('panel.settings.rules.update') }}" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-alert type="error">Revisá los campos marcados en rojo.</x-alert>
        @endif

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Cuándo se puede reservar</h2>
                <p class="mt-1 text-sm text-zinc-500">Así tus clientes no te sacan turnos encima ni demasiado lejos.</p>
            </div>

            <x-select name="min_advance_minutes" label="Anticipación mínima"
                :options="$options['min_advance_minutes']" :value="$barbershop->min_advance_minutes"
                hint="Con 1 hora, si son las 10:00, el primer turno que se puede pedir es a las 11:00." />

            <x-input name="max_advance_days" type="number" label="Hasta cuántos días adelante"
                :value="$barbershop->max_advance_days" inputmode="numeric" required
                :min="$options['max_advance_days']['min']" :max="$options['max_advance_days']['max']"
                hint="Con 30 días, hoy se puede reservar hasta dentro de un mes. Entre 1 y 90." />

            <x-select name="slot_interval_minutes" label="Intervalo de turnos"
                :options="$options['slot_interval_minutes']" :value="$barbershop->slot_interval_minutes"
                hint="Cada cuánto se ofrecen horarios. Con 15 minutos: 10:00, 10:15, 10:30…" />
        </section>

        <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Cancelaciones y abusos</h2>
                <p class="mt-1 text-sm text-zinc-500">Protegé tu agenda de cancelaciones a último momento.</p>
            </div>

            <x-select name="cancel_limit_minutes" label="Límite para cancelar"
                :options="$options['cancel_limit_minutes']" :value="$barbershop->cancel_limit_minutes"
                hint="Con 2 horas, un turno de las 15:00 se puede cancelar online hasta las 13:00. Después, te tienen que escribir." />

            <x-input name="max_future_bookings_per_phone" type="number" label="Turnos pendientes por WhatsApp"
                :value="$barbershop->max_future_bookings_per_phone" inputmode="numeric" required
                :min="$options['max_future_bookings_per_phone']['min']" :max="$options['max_future_bookings_per_phone']['max']"
                hint="Cuántos turnos a futuro puede tener reservados un mismo número a la vez. Entre 1 y 5." />
        </section>

        <div class="flex flex-col gap-3 pb-6 sm:flex-row sm:items-center">
            <x-button>Guardar</x-button>
            <x-button variant="link" :href="route('panel.home')" class="self-center">Volver</x-button>
        </div>
    </form>
</x-layouts.panel>
