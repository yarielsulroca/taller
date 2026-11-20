<?php

namespace App\Http\Requests\Fiscal;

use App\Domain\Fiscal\AmbienteArca;
use App\Domain\Roles\Permisos;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarConexionArcaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario instanceof User
            && Permisos::gestionarArca($usuario->rolesDeTaller());
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'activa' => ['required', 'boolean'],
            'ambiente' => ['required', Rule::enum(AmbienteArca::class)],
            'certificado' => ['nullable', 'file', 'max:512'],
            'clave' => ['nullable', 'file', 'max:512'],
        ];
    }
}
