<?php

namespace App\Http\Requests\Economia;

use App\Domain\Economia\MedioPago;
use App\Domain\Economia\TipoPagoMovimiento;
use App\Domain\Economia\TipoRetencion;
use App\Models\Movimiento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Movimiento::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'fecha' => ['required', 'date'],
            'monto' => ['required', 'string'],
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'tipo' => ['required', Rule::enum(TipoPagoMovimiento::class)],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'compra_id' => ['nullable', 'integer', 'exists:compras,id'],
            'rubro_id' => ['nullable', 'integer', 'exists:rubros,id'],
            'tipo_pago_id' => ['nullable', 'integer', 'exists:tipos_pago,id'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'adjunto' => ['nullable', 'file', 'max:10240'],
            'retenciones' => ['nullable', 'array', 'max:10'],
            'retenciones.*.tipo' => ['required_with:retenciones.*.monto', Rule::enum(TipoRetencion::class)],
            'retenciones.*.numero' => ['required_with:retenciones.*.monto', 'string', 'max:60'],
            'retenciones.*.monto' => ['nullable', 'string', 'max:20'],
            'certificados' => ['nullable', 'array', 'max:10'],
            'certificados.*' => ['file', 'max:10240'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            ...$this->validated(),
            'usuario_id' => $this->user()?->id,
        ];
    }
}
