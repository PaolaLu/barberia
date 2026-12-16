<?php

namespace App\Actions;

use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Yo también atiendo" (HU-08): crea la ficha de barbero del dueño, vinculada
 * a su propio usuario. Arranca con todos los servicios activos; después la
 * edita como cualquier otra.
 */
class AddOwnerAsBarber
{
    public function handle(User $owner): ?Barber
    {
        if (Barber::where('user_id', $owner->id)->exists()) {
            return null; // ya tiene su ficha
        }

        return DB::transaction(function () use ($owner) {
            $barber = new Barber([
                'name' => $owner->name,
                'is_active' => true,
                'sort_order' => (int) Barber::max('sort_order') + 1,
            ]);
            $barber->user()->associate($owner);
            $barber->save();

            $barber->services()->sync(Service::active()->pluck('id'));

            return $barber;
        });
    }
}
