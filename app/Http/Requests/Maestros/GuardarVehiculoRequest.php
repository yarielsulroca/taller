<?php

namespace App\Http\Requests\Maestros;

use App\Models\Vehiculo;
use App\Rules\PatenteValida;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarVehiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehiculo = $this->route('vehiculo');

        if ($vehiculo instanceof Vehiculo) {
            return $this->user()?->can('update', $vehiculo) ?? false;
        }

        return $this->user()?->can('create', Vehiculo::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patente' => ['required', new PatenteValida],
            'marca' => ['required', 'string', 'max:80'],
            'modelo' => ['required', 'string', 'max:80'],
            'anio' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'vin' => ['nullable', 'string', 'max:40'],
            'motor' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:40'],
            'km_actual' => ['required', 'integer', 'min:0'],
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
        ];
    }
}
