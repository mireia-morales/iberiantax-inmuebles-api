<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInmuebleRequest extends FormRequest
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
            'referencia_catastral' => ['required', 'string', 'size:20', 'alpha_num', 'unique:inmuebles,referencia_catastral'],
            'direccion' => ['required', 'string', 'max:255'],
        ];
    }
}