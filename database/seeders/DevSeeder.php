<?php

namespace Database\Seeders;

use App\Actions\SaveBarberSchedule;
use App\Enums\UserRole;
use App\Models\Barber;
use App\Models\Barbershop;
use App\Models\Service;
use App\Models\TimeOff;
use App\Models\User;
use App\Services\ImageResizer;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
            [
                'name' => 'Barbería El Tano',
                'primary_color' => '#C8102E',
                'is_active' => true,
                'phone' => '011 4321-5678',
                'whatsapp' => '5491122334455',
                'email' => 'hola@eltano.example',
                'address' => 'Av. Corrientes 1234',
                'city' => 'CABA',
                'maps_url' => 'https://maps.google.com/?q=Av.+Corrientes+1234,+CABA',
                'instagram_url' => 'https://instagram.com/barberiaeltano',
                'facebook_url' => 'https://facebook.com/barberiaeltano',
                'description' => 'Barbería de barrio desde 1998. Cortes clásicos y modernos, barba con toalla caliente y buena charla.',
                'opening_hours_text' => ['Lun a Vie: 10 a 20 h', 'Sáb: 9 a 14 h', 'Dom: cerrado'],
                // Reglas de reserva (HU-06): los valores por defecto.
                'min_advance_minutes' => 60,
                'max_advance_days' => 30,
                'cancel_limit_minutes' => 120,
                'max_future_bookings_per_phone' => 2,
                'slot_interval_minutes' => 15,
            ],
        );

        $this->seedImages($active);
        $this->seedServices($active);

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

        $this->seedBarbers($active);
    }

    /**
     * Barberos de El Tano (HU-08): Lucas con usuario, el dueño que también
     * atiende y Nico sin acceso al panel. Fotos con su inicial, dibujadas con GD.
     */
    private function seedBarbers(Barbershop $barbershop): void
    {
        $services = Service::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->pluck('id', 'name');
        $users = User::whereIn('email', ['barbero@barberia.test', 'dueno@barberia.test'])->pluck('id', 'email');

        $barbers = [
            ['Lucas Fernández', 'barbero@barberia.test', 'Especialista en fades y diseños.', [30, 64, 175], ['Corte', 'Corte + barba', 'Barba', 'Corte niño']],
            ['Marcelo Gómez', 'dueno@barberia.test', 'El Tano. Más de 25 años con la tijera.', [200, 16, 46], ['Corte', 'Corte + barba', 'Barba', 'Corte niño', 'Afeitado con toalla caliente']],
            ['Nico Díaz', null, 'Barba y afeitado clásico a navaja.', [21, 128, 61], ['Corte', 'Barba', 'Afeitado con toalla caliente']],
        ];

        $disk = Storage::disk('public');
        $images = app(ImageResizer::class);

        foreach ($barbers as $position => [$name, $email, $bio, $rgb, $serviceNames]) {
            $barber = Barber::withoutGlobalScopes()->firstOrNew(['barbershop_id' => $barbershop->id, 'name' => $name]);

            if ($barber->photo_path) {
                $disk->delete($barber->photo_path);
            }

            $barber->forceFill([
                'barbershop_id' => $barbershop->id,
                'user_id' => $email ? $users[$email] : null,
                'bio' => $bio,
                'is_active' => true,
                'sort_order' => $position + 1,
            ])->save();

            $barber->forceFill([
                'photo_path' => $images->store($this->demoAvatar($name, $rgb), 'barbershops/'.$barbershop->id.'/barbers', 'barber-'.$barber->id, 600, 600),
            ])->save();

            $barber->services()->sync($services->only($serviceNames)->values());
        }

        $this->seedSchedules($barbershop);
        $this->seedTimeOffs($barbershop);
    }

    /**
     * Bloqueos de ejemplo (HU-10), con fechas relativas a hoy para que siempre
     * haya próximos: un feriado, vacaciones de Lucas, Nico al médico y uno pasado.
     */
    private function seedTimeOffs(Barbershop $barbershop): void
    {
        TimeOff::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->delete();

        $barbers = Barber::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->pluck('id', 'name');
        $today = today();

        $timeOffs = [
            [null, $today->copy()->addDays(10), $today->copy()->addDays(11), 'Feriado'],
            [$barbers['Lucas Fernández'], $today->copy()->addDays(21), $today->copy()->addDays(28), 'Vacaciones'],
            [$barbers['Nico Díaz'], $today->copy()->addDay()->setTime(15, 0), $today->copy()->addDay()->setTime(17, 0), 'Médico'],
            [$barbers['Marcelo Gómez'], $today->copy()->subDays(30), $today->copy()->subDays(29), 'Trámite'],
        ];

        foreach ($timeOffs as [$barberId, $start, $end, $reason]) {
            (new TimeOff)->forceFill([
                'barbershop_id' => $barbershop->id,
                'barber_id' => $barberId,
                'starts_at' => $start,
                'ends_at' => $end,
                'reason' => $reason,
            ])->save();
        }
    }

    /** Horario semanal de los barberos de El Tano (HU-09), con descanso al mediodía. */
    private function seedSchedules(Barbershop $barbershop): void
    {
        $split = static fn (array $days, array $slots) => array_fill_keys($days, $slots);

        $schedules = [
            'Lucas Fernández' => $split([1, 2, 3, 4, 5], [['10:00', '14:00'], ['15:00', '20:00']]) + [6 => [['09:00', '14:00']]],
            'Marcelo Gómez' => $split([2, 3, 4, 5, 6], [['09:00', '13:00'], ['14:00', '19:00']]),
            'Nico Díaz' => $split([1, 2, 3, 4, 5, 6], [['12:00', '20:00']]),
        ];

        $barbers = Barber::withoutGlobalScopes()->where('barbershop_id', $barbershop->id)->pluck('id', 'name');
        $save = app(SaveBarberSchedule::class);

        foreach ($schedules as $name => $week) {
            $week = array_map(fn ($slots) => array_map(fn ($s) => ['start' => $s[0], 'end' => $s[1]], $slots), $week);
            $save->handle(Barber::withoutGlobalScopes()->findOrFail($barbers[$name]), $week);
        }
    }

    /** Foto de ejemplo: círculo de color con la inicial. */
    private function demoAvatar(string $name, array $rgb): GdImage
    {
        $img = $this->canvas(600, 600);
        imagefilledellipse($img, 300, 300, 596, 596, imagecolorallocate($img, ...$rgb));
        $this->bigText($img, mb_strtoupper(substr(Str::ascii($name), 0, 1)), 5, 22, 300, 300, [255, 255, 255]);

        return $img;
    }

    /** Servicios de El Tano (HU-07); "Color" queda inactivo para ver cómo se muestra. */
    private function seedServices(Barbershop $barbershop): void
    {
        $services = [
            ['Corte', 30, 12000, 'Con máquina o tijera, lavado incluido.', true],
            ['Corte + barba', 45, 16000, 'El combo de siempre.', true],
            ['Barba', 20, 7000, 'Perfilado y arreglo con navaja.', true],
            ['Corte niño', 30, 9000, 'Hasta 12 años.', true],
            ['Afeitado con toalla caliente', 30, 9000, 'Afeitado clásico a navaja.', true],
            ['Color', 90, 25000, 'Mechitas o color completo.', false],
        ];

        foreach ($services as $position => [$name, $minutes, $price, $description, $active]) {
            Service::withoutGlobalScopes()->updateOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $name],
                [
                    'duration_minutes' => $minutes,
                    'price' => $price,
                    'description' => $description,
                    'is_active' => $active,
                    'sort_order' => $position + 1,
                ],
            );
        }
    }

    /**
     * Logo y portada de ejemplo dibujados con GD (sin bajar nada de internet).
     * Pasan por el mismo ImageResizer que usa la app.
     */
    private function seedImages(Barbershop $barbershop): void
    {
        $disk = Storage::disk('public');
        $disk->delete(array_filter([$barbershop->logo_path, $barbershop->cover_path]));

        $images = app(ImageResizer::class);

        $barbershop->update([
            'logo_path' => $images->store($this->demoLogo(), 'barbershops/'.$barbershop->id, 'logo', 512, 512),
            'cover_path' => $images->store($this->demoCover(), 'barbershops/'.$barbershop->id, 'cover', 1600, 900),
        ]);
    }

    private function demoLogo(): GdImage
    {
        $img = $this->canvas(512, 512);
        $red = imagecolorallocate($img, 200, 16, 46);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledellipse($img, 256, 256, 508, 508, $red);
        imagefilledellipse($img, 256, 256, 450, 450, $white);
        imagefilledellipse($img, 256, 256, 426, 426, $red);

        $this->bigText($img, 'EL TANO', 5, 6, 256, 230, [255, 255, 255]);
        $this->bigText($img, 'BARBERIA', 3, 4, 256, 320, [255, 255, 255]);

        return $img;
    }

    private function demoCover(): GdImage
    {
        $img = imagecreatetruecolor(1600, 600);
        imagefill($img, 0, 0, imagecolorallocate($img, 24, 24, 27));

        // Franjas de poste de barbería (rojo, blanco, azul) en diagonal.
        $colors = [
            imagecolorallocate($img, 200, 16, 46),
            imagecolorallocate($img, 245, 245, 245),
            imagecolorallocate($img, 30, 64, 175),
            imagecolorallocate($img, 245, 245, 245),
        ];
        for ($i = -12, $c = 0; $i < 12; $i++, $c++) {
            $x = $i * 60;
            imagefilledpolygon($img, [$x, 600, $x + 60, 600, $x + 660, 0, $x + 600, 0], $colors[$c % 4]);
        }
        imagefilledrectangle($img, 520, 0, 1600, 600, imagecolorallocate($img, 24, 24, 27));

        $this->bigText($img, 'BARBERIA EL TANO', 5, 5, 1060, 250, [255, 255, 255]);
        $this->bigText($img, 'CORTES - BARBA - DESDE 1998', 3, 3, 1060, 350, [200, 200, 205]);

        return $img;
    }

    private function canvas(int $width, int $height): GdImage
    {
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);

        return $img;
    }

    /** Texto con la fuente interna de GD, agrandado y centrado en ($cx, $cy). */
    private function bigText(GdImage $img, string $text, int $font, int $scale, int $cx, int $cy, array $rgb): void
    {
        $w = imagefontwidth($font) * strlen($text);
        $h = imagefontheight($font);

        $small = $this->canvas($w, $h);
        imagestring($small, $font, 0, 0, $text, imagecolorallocate($small, ...$rgb));

        imagecopyresized($img, $small, $cx - intdiv($w * $scale, 2), $cy - intdiv($h * $scale, 2), 0, 0, $w * $scale, $h * $scale, $w, $h);
    }
}
