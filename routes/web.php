<?php

use App\Http\Controllers\Admin\BarbershopController;
use App\Http\Controllers\Panel\BarberController;
use App\Http\Controllers\Panel\BarberScheduleController;
use App\Http\Controllers\Panel\BarbershopSettingsController;
use App\Http\Controllers\Panel\BookingRulesController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\TimeOffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/auth.php';

// Panel de la barbería (dueño y barbero).
Route::middleware(['auth', 'active', 'role:owner,barber'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {
        Route::view('/', 'panel.home')->name('home');

        // Configuración de la barbería: solo el dueño (HU-05 en adelante).
        Route::middleware('can:manage-barbershop')
            ->controller(BarbershopSettingsController::class)
            ->group(function () {
                Route::get('/configuracion', 'edit')->name('settings');
                Route::put('/configuracion', 'update')->name('settings.update');
            });

        Route::middleware('can:manage-barbershop')
            ->controller(BookingRulesController::class)
            ->group(function () {
                Route::get('/configuracion/reglas', 'edit')->name('settings.rules');
                Route::put('/configuracion/reglas', 'update')->name('settings.rules.update');
            });

        // Servicios (HU-07): solo el dueño.
        Route::middleware('can:manage-barbershop')
            ->controller(ServiceController::class)
            ->prefix('servicios')
            ->name('services.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/nuevo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{service}/editar', 'edit')->name('edit');
                Route::put('/{service}', 'update')->name('update');
                Route::patch('/{service}/estado', 'toggleStatus')->name('status');
                Route::patch('/{service}/mover', 'move')->name('move');
            });

        // Barberos (HU-08): solo el dueño.
        Route::middleware('can:manage-barbershop')
            ->controller(BarberController::class)
            ->prefix('barberos')
            ->name('barbers.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/nuevo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::post('/yo', 'addMe')->name('add-me');
                Route::get('/{barber}/editar', 'edit')->name('edit');
                Route::put('/{barber}', 'update')->name('update');
                Route::patch('/{barber}/estado', 'toggleStatus')->name('status');
                Route::patch('/{barber}/mover', 'move')->name('move');
                Route::post('/{barber}/invitacion', 'resendInvitation')->name('invitation');
            });

        // Horario semanal (HU-09): lo edita el dueño; el barbero ve el suyo en /mi-horario.
        Route::middleware('can:manage-barbershop')
            ->controller(BarberScheduleController::class)
            ->prefix('barberos')
            ->name('barbers.schedule.')
            ->group(function () {
                Route::get('/{barber}/horario', 'edit')->name('edit');
                Route::put('/{barber}/horario', 'update')->name('update');
            });
        Route::get('/mi-horario', [BarberScheduleController::class, 'mine'])->name('my-schedule');

        // Bloqueos de agenda (HU-10): dueño y barbero; la Policy decide qué puede cada uno.
        Route::controller(TimeOffController::class)
            ->prefix('bloqueos')
            ->name('time-offs.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/nuevo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::delete('/{timeOff}', 'destroy')->name('destroy');
            });
    });

// Panel del superadmin (HU-03 / HU-04).
Route::middleware(['auth', 'active', 'role:superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::controller(BarbershopController::class)->group(function () {
            Route::get('/', 'index')->name('home');
            Route::get('/barberias/nueva', 'create')->name('barbershops.create');
            Route::post('/barberias', 'store')->name('barbershops.store');
            Route::patch('/barberias/{barbershop}/estado', 'toggleStatus')->name('barbershops.status');
            Route::post('/barberias/{barbershop}/invitacion', 'resendInvitation')->name('barbershops.invitation');
        });
    });
