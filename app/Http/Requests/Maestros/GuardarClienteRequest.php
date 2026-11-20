<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Cliente;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cliente = $this->route('cliente');

        if ($cliente instanceof Cliente) {
            return $this->user()?->can('update', $cliente) ?? false;
        }

        return $this->user()?->can('create', Cliente::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:180'],
            'tipo_doc' => ['required', Rule::enum(TipoDocumento::class)],
            'nro_doc' => ['required', 'string', 'max:20'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'cond_iva' => ['required', Rule::enum(CondicionIva::class)],
            'tipo_persona' => ['required', Rule::enum(TipoPersona::class)],
            'forma_juridica' => ['nullable', Rule::enum(FormaJuridica::class)],
            'empresa_id' => ['nullable', 'integer', 'exists:empresas,id'],
        ];
    }
}
