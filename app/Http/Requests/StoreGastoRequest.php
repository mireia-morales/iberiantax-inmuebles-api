<?php

namespace App\Http\Requests;

use App\Enums\CategoriaGasto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGastoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categoria' => ['required', Rule::enum(CategoriaGasto::class)],
            'importe' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }
}