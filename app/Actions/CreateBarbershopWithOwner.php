<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alta de una barbería nueva con su dueño (HU-03).
 * El dueño queda con una contraseña aleatoria que nadie conoce: la define él
 * con el link del email de bienvenida.
 */
class CreateBarbershopWithOwner
{
    public function __construct(private SendOwnerInvitation $sendInvitation) {}

    /**
     * @param  array{name: string, slug: string, primary_color: string, owner_name: string, owner_email: string}  $data
     */
    public function handle(array $data): Barbershop
    {
        [$barbershop, $owner] = DB::transaction(function () use ($data) {
            $barbershop = Barbershop::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'primary_color' => $data['primary_color'],
                'is_active' => true,
            ]);

            $owner = new User;
            $owner->forceFill([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Str::random(40),
                'role' => UserRole::Owner,
                'barbershop_id' => $barbershop->id,
                'is_active' => true,
                'email_verified_at' => null, // se marca cuando define su contraseña
            ])->save();

            return [$barbershop, $owner];
        });

        // Fuera de la transacción: si el email falla, la barbería queda creada
        // y se puede reenviar la invitación desde el listado.
        $this->sendInvitation->handle($owner);

        return $barbershop;
    }
}
