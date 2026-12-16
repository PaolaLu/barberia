<x-layouts.panel title="Barberías">
    <div class="mb-4">
        <x-button :href="route('admin.barbershops.create')">Nueva barbería</x-button>
    </div>

    @if ($barbershops->isEmpty())
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="text-zinc-700">Todavía no hay barberías. Creá la primera.</p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($barbershops as $barbershop)
                <li class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="size-4 shrink-0 rounded-full" style="background-color: {{ $barbershop->primary_color }}"></span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $barbershop->name }}</p>
                                <p class="truncate text-sm text-zinc-500">/{{ $barbershop->slug }}</p>
                            </div>
                        </div>

                        @if ($barbershop->is_active)
                            <span class="shrink-0 rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Activa</span>
                        @else
                            <span class="shrink-0 rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">Suspendida</span>
                        @endif
                    </div>

                    <dl class="mt-3 space-y-1 text-sm text-zinc-600">
                        <div class="flex gap-1">
                            <dt>Dueño:</dt>
                            <dd class="min-w-0 truncate">
                                @if ($barbershop->owner)
                                    {{ $barbershop->owner->name }} · {{ $barbershop->owner->email }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div class="flex gap-1">
                            <dt>Alta:</dt>
                            <dd>{{ $barbershop->created_at->format('d/m/Y') }}</dd>
                        </div>
                    </dl>

                    @if ($barbershop->owner && ! $barbershop->owner->email_verified_at)
                        <p class="mt-2 text-sm font-medium text-amber-700">El dueño todavía no creó su contraseña.</p>
                    @endif

                    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                        <form method="POST" action="{{ route('admin.barbershops.status', $barbershop) }}"
                            @if ($barbershop->is_active)
                                data-confirm="¿Suspender «{{ $barbershop->name }}»? Sus usuarios no van a poder entrar."
                                onsubmit="return confirm(this.dataset.confirm)"
                            @endif>
                            @csrf
                            @method('PATCH')
                            <x-button :variant="$barbershop->is_active ? 'danger' : 'secondary'" class="w-full sm:w-auto">
                                {{ $barbershop->is_active ? 'Suspender' : 'Activar' }}
                            </x-button>
                        </form>

                        @if ($barbershop->owner && ! $barbershop->owner->email_verified_at)
                            <form method="POST" action="{{ route('admin.barbershops.invitation', $barbershop) }}">
                                @csrf
                                <x-button variant="secondary" class="w-full sm:w-auto">Reenviar invitación</x-button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-4">
            {{ $barbershops->links() }}
        </div>
    @endif
</x-layouts.panel>
