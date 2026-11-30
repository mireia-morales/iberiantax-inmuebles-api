<?php

namespace App\Http\Resources;

use App\Models\Inmueble;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Inmueble
 */
class InmuebleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'referencia_catastral' => $this->referencia_catastral,
            'direccion' => $this->direccion,
            'created_at' => $this->created_at,
        ];
    }
}