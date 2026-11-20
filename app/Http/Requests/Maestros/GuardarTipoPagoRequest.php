<?php

namespace App\Http\Requests\Maestros;

use App\Models\TipoPago;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarTipoPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tipoPago = $this->route('tipo_pago');

        if ($tipoPago instanceof TipoPago) {
            return $this->user()?->can('update', $tipoPago) ?? false;
        }

        return $this->user()?->can('create', TipoPago::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
        ];
    }
}
