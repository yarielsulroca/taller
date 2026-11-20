<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Proveedor;
use App\Rules\CuitValido;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProveedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proveedor = $this->route('proveedor');

        if ($proveedor instanceof Proveedor) {
            return $this->user()?->can('update', $proveedor) ?? false;
        }

        return $this->user()?->can('create', Proveedor::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:180'],
            'cuit' => ['required', new CuitValido],
            'tipo_persona' => ['required', Rule::enum(TipoPersona::class)],
            'forma_juridica' => ['nullable', Rule::enum(FormaJuridica::class)],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'cond_pago' => ['required', Rule::enum(CondicionPago::class)],
            'cond_iva' => ['nullable', Rule::enum(CondicionIva::class)],
        ];
    }
}
