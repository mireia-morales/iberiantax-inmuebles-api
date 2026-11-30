<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return ['mensaje' => 'pong'];
});

Route::post('/eco', function (Request $request) {
    return response()->json([
        'recibido' => true,
        'tu_nombre' => $request->input('nombre'),
        'tu_edad_dentro_de_10_anios' => $request->input('edad') + 10,
    ], 201);
});


use App\Http\Controllers\GastoController;
use App\Http\Controllers\InmuebleController;

Route::post('/inmuebles', [InmuebleController::class, 'store'])
    ->name('inmuebles.store');

Route::post('/inmuebles/{inmueble}/gastos', [GastoController::class, 'store'])
    ->name('inmuebles.gastos.store');

Route::get('/inmuebles/{inmueble}/gastos/resumen', [GastoController::class, 'resumenAnual'])
    ->name('inmuebles.gastos.resumen');