<?php

return [

    /*
    | Direcciones web (slugs) que ninguna barbería puede usar porque chocan con
    | rutas del sistema (D-04). La ruta pública /{slug} (HU-20) usa esta misma lista.
    */
    'reserved_slugs' => [
        'admin', 'api', 'build', 'storage', 'up', 'vendor',
        'login', 'logout', 'register', 'forgot-password', 'reset-password',
        'panel', 'privacidad', 'terminos', 'ayuda', 'soporte', 'contacto',
        'reservar', 'turnos', 'cancelar', 'livewire', 'favicon.ico', 'robots.txt',
    ],

    /*
    | Reglas de reserva (HU-06). Opciones fijas con textos claros para el dueño
    | (D-27). Las claves son minutos y se guardan tal cual en `barbershops`.
    */
    'booking_rules' => [
        'min_advance_minutes' => [
            0 => 'Sin mínimo',
            15 => '15 minutos',
            30 => '30 minutos',
            60 => '1 hora',
            120 => '2 horas',
            180 => '3 horas',
            240 => '4 horas',
            720 => '12 horas',
            1440 => '24 horas',
        ],
        'cancel_limit_minutes' => [
            0 => 'Hasta la hora del turno',
            30 => 'Hasta 30 minutos antes',
            60 => 'Hasta 1 hora antes',
            120 => 'Hasta 2 horas antes',
            180 => 'Hasta 3 horas antes',
            360 => 'Hasta 6 horas antes',
            720 => 'Hasta 12 horas antes',
            1440 => 'Hasta 24 horas antes',
            2880 => 'Hasta 48 horas antes',
        ],
        'slot_interval_minutes' => [
            10 => 'Cada 10 minutos',
            15 => 'Cada 15 minutos',
            20 => 'Cada 20 minutos',
            30 => 'Cada 30 minutos',
            60 => 'Cada 1 hora',
        ],
        'max_advance_days' => ['min' => 1, 'max' => 90],
        'max_future_bookings_per_phone' => ['min' => 1, 'max' => 5],
    ],

];
