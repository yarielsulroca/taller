<?php

namespace App\Http\Requests\Fiscal;

use App\Models\Taller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarPuntoVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Taller::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'taller_id' => ['required', 'integer', 'exists:talleres,id'],
            'numero' => ['required', 'integer', 'min:1', 'max:99999'],
            'alias' => ['nullable', 'string', 'max:80'],
        ];
    }
}
