<?php

namespace App\Http\Requests\Economia;

use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Fiscal\CondicionIva;
use App\Models\Comprobante;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Comprobante::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'origen' => ['required', Rule::enum(OrigenComprobante::class)],
            'tipo' => ['required', Rule::enum(TipoComprobante::class)],
            'cuit_emisor' => ['required_unless:origen,taller', 'nullable', 'string'],
            'emisor_razon' => ['required_unless:origen,taller', 'nullable', 'string', 'max:255'],
            'emisor_cond_iva' => ['nullable', Rule::enum(CondicionIva::class)],
            'receptor_razon' => ['nullable', 'string', 'max:255'],
            'receptor_cond_iva' => ['nullable', Rule::enum(CondicionIva::class)],
            'pto_venta' => ['nullable', 'integer', 'min:1'],
            'numero' => ['nullable', 'integer', 'min:1'],
            'cae' => ['nullable', 'string', 'max:14'],
            'fecha' => ['required', 'date'],
            'neto' => ['required', 'string'],
            'iva' => ['required', 'string'],
            'no_gravado' => ['nullable', 'string'],
            'percepciones' => ['nullable', 'string'],
            'total' => ['required', 'string'],
            'naturaleza' => ['nullable', Rule::enum(NaturalezaMovimiento::class)],
            'orden_ids' => ['nullable', 'array'],
            'orden_ids.*' => ['integer', 'exists:ordenes,id'],
            'ivas' => ['required', 'array', 'min:1'],
            'ivas.*.alicuota' => ['required', Rule::enum(AlicuotaIva::class)],
            'ivas.*.neto' => ['required', 'string'],
            'ivas.*.iva' => ['required', 'string'],
        ];
    }
}
