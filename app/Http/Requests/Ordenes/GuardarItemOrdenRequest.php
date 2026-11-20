<?php

namespace App\Http\Requests\Ordenes;

use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\OrigenPieza;
use App\Domain\Ordenes\TipoItem;
use App\Models\OrdenTrabajo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarItemOrdenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $orden = $this->route('orden');

        return $orden instanceof OrdenTrabajo
            && ($this->user()?->can('update', $orden) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoItem::class)],
            'descripcion' => ['required', 'string', 'max:255'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'precio_unitario' => ['nullable', 'string', 'max:20'],
            'descuento' => ['nullable', 'string', 'max:20'],
            'costo_unitario' => ['nullable', 'string', 'max:20'],
            'origen_pieza' => ['nullable', Rule::enum(OrigenPieza::class)],
            'mecanico_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'estado' => ['nullable', Rule::enum(EstadoItem::class)],
            'motivo_no_realizado' => ['nullable', 'string', 'max:500'],
        ];
    }
}
