<?php

namespace App\Http\Resources;

use App\Models\Gasto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Gasto
 */
class GastoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inmueble_id' => $this->inmueble_id,
            'categoria' => $this->categoria->value,
            'importe' => $this->importe,
            'fecha' => $this->fecha->toDateString(),
            'descripcion' => $this->descripcion,
            'created_at' => $this->created_at,
        ];
    }
}