<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BusquedaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Vacío = listar recientes/activos (tablet: tocar y elegir sin tipear).
            'q' => ['nullable', 'string', 'max:120'],
            'taller' => ['nullable', 'integer'],
        ];
    }
}
