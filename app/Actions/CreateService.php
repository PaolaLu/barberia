<?php

namespace App\Actions;

use App\Models\Service;

/** Alta de un servicio: queda último en la lista (HU-07). */
class CreateService
{
    /** @param  array<string, mixed>  $data */
    public function handle(array $data): Service
    {
        // El global scope ya limita la consulta a la barbería actual.
        $last = (int) Service::max('sort_order');

        return Service::create([...$data, 'sort_order' => $last + 1, 'is_active' => true]);
    }
}
