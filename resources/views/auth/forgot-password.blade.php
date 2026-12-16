<x-layouts.auth title="Recuperar contraseña">
    @if (session('status'))
        <x-alert class="mb-4">{{ session('status') }}</x-alert>
    @endif

    <p class="mb-5 text-sm text-zinc-600">
        Escribí tu email y te mandamos un link para crear una contraseña nueva.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <x-input name="email" type="email" label="Email" autocomplete="username" inputmode="email" required autofocus />

        <x-button class="sm:w-full">Enviar link</x-button>

        <p class="text-center">
            <x-button variant="link" :href="route('login')">Volver a ingresar</x-button>
        </p>
    </form>
</x-layouts.auth>
