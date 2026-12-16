<x-layouts.auth title="Ingresar">
    @if (session('status'))
        <x-alert class="mb-4">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <x-input name="email" type="email" label="Email" autocomplete="username" inputmode="email" required autofocus />

        <x-input name="password" type="password" label="Contraseña" autocomplete="current-password" required />

        <label class="flex items-center gap-2 text-sm text-zinc-700">
            <input type="checkbox" name="remember" class="size-5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900" @checked(old('remember'))>
            Recordarme en este dispositivo
        </label>

        <x-button class="sm:w-full">Ingresar</x-button>

        <p class="text-center">
            <x-button variant="link" :href="route('password.request')">Olvidé mi contraseña</x-button>
        </p>
    </form>
</x-layouts.auth>
