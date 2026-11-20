<?php

namespace App\Http\Requests\Economia;

use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\PeriodicidadCuota;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Compra;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Compra::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'proveedor_id' => ['required', 'integer', 'exists:proveedores,id'],
            'orden_id' => ['nullable', 'integer', 'exists:ordenes,id'],
            'fecha' => ['required', 'date'],
            'cond_pago' => ['required', Rule::enum(CondicionPago::class)],
            'fecha_vencimiento' => ['nullable', 'date'],
            'cantidad_cuotas' => ['nullable', 'integer', 'min:1', 'max:24'],
            'periodicidad' => ['nullable', Rule::enum(PeriodicidadCuota::class)],
            'tipo_comprobante' => ['nullable', Rule::enum(TipoComprobante::class)],
            'pto_venta' => ['nullable', 'integer', 'min:1'],
            'numero' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.descripcion' => ['required', 'string', 'max:255'],
            'items.*.cantidad' => ['required', 'string'],
            'items.*.precio' => ['required', 'string'],
            'items.*.alicuota' => ['required', Rule::enum(AlicuotaIva::class)],
        ];
    }
}
