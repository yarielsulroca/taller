<?php

namespace App\Http\Requests\Ordenes;

use App\Models\OrdenTrabajo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AbrirOrdenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', OrdenTrabajo::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'vehiculo_id' => ['required', 'integer', 'exists:vehiculos,id'],
            'mecanico_responsable_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'km_ingreso' => ['required', 'integer', 'min:0'],
            'motivo' => ['required', 'string', 'max:500'],
            'forzar' => ['sometimes', 'boolean'],
        ];
    }
}
