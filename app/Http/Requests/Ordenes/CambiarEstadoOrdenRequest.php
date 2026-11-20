<?php

namespace App\Http\Requests\Ordenes;

use App\Domain\Ordenes\CanalAprobacion;
use App\Domain\Ordenes\EstadoOT;
use App\Models\OrdenTrabajo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoOrdenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $orden = $this->route('orden');

        return $orden instanceof OrdenTrabajo
            && ($this->user()?->can('transicionar', $orden) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hacia' => ['required', Rule::enum(EstadoOT::class)],
            'motivo' => ['nullable', 'string', 'max:500'],
            'diagnostico' => ['nullable', 'string', 'max:4000'],
            'vigencia_dias' => ['nullable', 'integer', 'min:1', 'max:90'],
            'aprobacion_quien' => ['nullable', 'string', 'max:120'],
            'aprobacion_canal' => ['nullable', Rule::enum(CanalAprobacion::class)],
            'version' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
