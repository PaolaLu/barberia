<x-layouts.auth title="Nueva contraseña">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input name="email" type="email" label="Email" :value="$request->email" autocomplete="username" required />

        <x-input name="password" type="password" label="Contraseña nueva" autocomplete="new-password" hint="Mínimo 8 caracteres." required autofocus />

        <x-input name="password_confirmation" type="password" label="Repetí la contraseña" autocomplete="new-password" required />

        <x-button class="sm:w-full">Guardar contraseña</x-button>
    </form>
</x-layouts.auth>
