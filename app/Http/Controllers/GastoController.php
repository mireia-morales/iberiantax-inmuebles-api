<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGastoRequest;
use App\Http\Resources\GastoResource;
use App\Models\Inmueble;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GastoController extends Controller
{
    public function store(StoreGastoRequest $request, Inmueble $inmueble): JsonResponse
    {
        $gasto = $inmueble->gastos()->create($request->validated());

        return (new GastoResource($gasto))
            ->response()
            ->setStatusCode(201);
    }

    public function resumenAnual(Request $request, Inmueble $inmueble): JsonResponse
    {
        $validated = $request->validate([
            'anio' => ['required', 'integer', 'between:1900,'.now()->year],
        ]);

        $gastos = $inmueble->gastos()
            ->whereYear('fecha', $validated['anio'])
            ->orderBy('fecha')
            ->get();

        $totalesPorCategoria = $gastos
            ->groupBy(fn ($gasto) => $gasto->categoria->value)
            ->map(fn ($grupo) => round($grupo->sum('importe'), 2))
            ->sortKeys();

        return response()->json([
            'inmueble' => $inmueble->referencia_catastral,
            'anio' => (int) $validated['anio'],
            'total' => round($gastos->sum('importe'), 2),
            'totales_por_categoria' => $totalesPorCategoria,
            'gastos' => GastoResource::collection($gastos),
        ]);
    }
}