<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Fiscal\CondicionIva;
use App\Models\Taller;
use App\Rules\CuitValido;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarTallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taller = $this->route('taller');

        if ($taller instanceof Taller) {
            return $this->user()?->can('update', $taller) ?? false;
        }

        return $this->user()?->can('create', Taller::class) ?? false;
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
            'cond_iva_desde' => ['nullable', 'date'],
            'domicilio' => ['nullable', 'string', 'max:255'],
            'inicio_actividades' => ['nullable', 'date'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
