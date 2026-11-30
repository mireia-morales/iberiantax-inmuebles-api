<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInmuebleRequest;
use App\Http\Resources\InmuebleResource;
use App\Models\Inmueble;
use Illuminate\Http\JsonResponse;

class InmuebleController extends Controller
{
    public function store(StoreInmuebleRequest $request): JsonResponse
    {
        $inmueble = Inmueble::create($request->validated());

        return (new InmuebleResource($inmueble))
            ->response()
            ->setStatusCode(201);
    }
}