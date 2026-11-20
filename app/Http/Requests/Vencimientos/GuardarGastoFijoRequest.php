<?php

namespace App\Http\Requests\Vencimientos;

use App\Domain\Vencimientos\PeriodicidadGasto;
use App\Models\GastoFijo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarGastoFijoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gasto = $this->route('gasto_fijo');

        if ($gasto instanceof GastoFijo) {
            return $this->user()?->can('update', $gasto) ?? false;
        }

        return $this->user()?->can('create', GastoFijo::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'concepto' => ['required', 'string', 'max:120'],
            'monto_estimado' => ['required', 'string', 'max:20'],
            'periodicidad' => ['required', Rule::enum(PeriodicidadGasto::class)],
            'dia_vencimiento' => ['required', 'integer', 'min:1', 'max:31'],
            'inicio' => ['required', 'date'],
            'fin' => ['nullable', 'date'],
            'dias_aviso' => ['nullable', 'integer', 'min:0', 'max:60'],
            'rubro_id' => ['nullable', 'integer', 'exists:rubros,id'],
        ];
    }
}
