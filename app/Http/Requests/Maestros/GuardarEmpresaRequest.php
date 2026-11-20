<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Empresa;
use App\Rules\CuitValido;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $empresa = $this->route('empresa');

        if ($empresa instanceof Empresa) {
            return $this->user()?->can('update', $empresa) ?? false;
        }

        return $this->user()?->can('create', Empresa::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'razon_social' => ['required', 'string', 'max:180'],
            'cuit' => ['required', new CuitValido],
            'cond_iva' => ['required', Rule::enum(CondicionIva::class)],
            'tipo_persona' => ['required', Rule::enum(TipoPersona::class)],
            'forma_juridica' => ['nullable', Rule::enum(FormaJuridica::class)],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
