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

];
