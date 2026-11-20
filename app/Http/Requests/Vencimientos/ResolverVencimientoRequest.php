<?php

namespace App\Http\Requests\Vencimientos;

use App\Domain\Economia\MedioPago;
use App\Models\Vencimiento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolverVencimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vencimiento = $this->route('vencimiento');

        return $vencimiento instanceof Vencimiento
            && ($this->user()?->can('resolver', $vencimiento) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        if ($this->routeIs('vencimientos.omitir')) {
            return [
                'motivo' => ['required', 'string', 'max:255'],
            ];
        }

        return [
            'monto' => ['required', 'string', 'max:20'],
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'fecha' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'rubro_id' => ['nullable', 'integer', 'exists:rubros,id'],
            'tipo_pago_id' => ['nullable', 'integer', 'exists:tipos_pago,id'],
            'adjunto' => ['nullable', 'file', 'max:10240'],
        ];
    }
}
