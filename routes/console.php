<?php

use Illuminate\Support\Facades\Schedule;

/*
| Hostinger no permite procesos persistentes: un único cron en hPanel ejecuta
| `php artisan schedule:run` cada minuto, y este schedule procesa la cola
| `database` hasta vaciarla y termina.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();
