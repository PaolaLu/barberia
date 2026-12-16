<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Datos para probar en local. Nunca corre fuera de APP_ENV=local.
 * Todas las contraseñas son "password".
 */
class DevSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command?->warn('DevSeeder solo corre en local. Omitido.');

            return;
        }

        $active = Barbershop::updateOrCreate(
            ['slug' => 'barberia-el-tano'],
            ['name' => 'Barbería El Tano', 'primary_color' => '#C8102E', 'is_active' => true],
        );

        $suspended = Barbershop::updateOrCreate(
            ['slug' => 'barberia-suspendida'],
            ['name' => 'Barbería Suspendida', 'primary_color' => '#1F2937', 'is_active' => false],
        );

        $password = Hash::make('password');

        $users = [
            ['superadmin@barberia.test', 'Super Admin', UserRole::Superadmin, null],
            ['dueno@barberia.test', 'Marcelo Gómez', UserRole::Owner, $active->id],
            ['barbero@barberia.test', 'Lucas Fernández', UserRole::Barber, $active->id],
            ['suspendido@barberia.test', 'Jorge Ruiz', UserRole::Owner, $suspended->id],
        ];

        foreach ($users as [$email, $name, $role, $barbershopId]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => $role,
                'barbershop_id' => $barbershopId,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
