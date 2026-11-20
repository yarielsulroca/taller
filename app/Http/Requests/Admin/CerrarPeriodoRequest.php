<?php

namespace App\Http\Requests\Admin;

use App\Domain\Roles\Permisos;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CerrarPeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Permisos::cerrarPeriodo($this->user()?->rolesDeTaller() ?? []);
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
