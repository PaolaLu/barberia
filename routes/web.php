<?php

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
        Route::view('/configuracion', 'panel.settings')
            ->middleware('can:manage-barbershop')
            ->name('settings');
    });

// Panel del superadmin (HU-03 / HU-04).
Route::middleware(['auth', 'active', 'role:superadmin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.home')->name('home');
    });
