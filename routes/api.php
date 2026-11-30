<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\InmuebleController;

Route::post('/inmuebles', [InmuebleController::class, 'store'])
    ->name('inmuebles.store');

Route::post('/inmuebles/{inmueble}/gastos', [GastoController::class, 'store'])
    ->name('inmuebles.gastos.store');

Route::get('/inmuebles/{inmueble}/gastos/resumen', [GastoController::class, 'resumenAnual'])
    ->name('inmuebles.gastos.resumen');