<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CargaCombustibleController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\FlotaResumenController;
use App\Http\Controllers\MantencionController;
use App\Http\Controllers\ReporteEquipoController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/flota/resumen', [FlotaResumenController::class, 'show'])->name('flota.resumen');
    Route::get('/equipos/mantencion-preventiva', [EquipoController::class, 'requierenMantencionPreventiva'])
        ->name('equipos.mantencion-preventiva.index');
    Route::get('/equipos/{equipo}/reporte', [ReporteEquipoController::class, 'show'])
        ->name('equipos.reporte');

    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

    Route::apiResource('equipos', EquipoController::class);
    Route::post('/equipos/{equipo}/cargas-combustible', [CargaCombustibleController::class, 'store'])
        ->name('equipos.cargas-combustible.store');
    Route::get('/equipos/{equipo}/mantenciones', [MantencionController::class, 'index'])
        ->name('equipos.mantenciones.index');
    Route::post('/equipos/{equipo}/mantenciones', [MantencionController::class, 'store'])
        ->name('equipos.mantenciones.store');
    Route::patch('/mantenciones/{mantencion}', [MantencionController::class, 'update'])
        ->name('mantenciones.update');
});
