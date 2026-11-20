<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Domain\Roles\Rol;
use App\Models\Trabajador;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarTrabajadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trabajador = $this->route('trabajador');

        if ($trabajador instanceof Trabajador) {
            return $this->user()?->can('update', $trabajador) ?? false;
        }

        return $this->user()?->can('create', Trabajador::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:180'],
            'tipo_remuneracion' => ['required', Rule::enum(TipoRemuneracion::class)],
            'periodicidad_pago' => ['required', Rule::enum(PeriodicidadPago::class)],
            'monto_periodo' => ['required_if:tipo_remuneracion,sueldo', 'nullable', 'string'],
            'valor_hora' => ['required_if:tipo_remuneracion,jornal', 'nullable', 'string'],
            'porcentaje_comision' => ['required_if:tipo_remuneracion,comision', 'nullable', 'numeric', 'min:0', 'max:100'],
            'puede_entrar' => ['sometimes', 'boolean'],
            'email' => ['required_if:puede_entrar,1,true,on', 'nullable', 'email', 'max:120'],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['required_if:puede_entrar,1,true,on', 'nullable', 'array'],
            'roles.*' => [Rule::enum(Rol::class)],
        ];
    }
}
