<?php

use App\Http\Controllers\Admin\BarbershopController;
use App\Http\Controllers\Panel\BarbershopSettingsController;
use App\Http\Controllers\Panel\BookingRulesController;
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
