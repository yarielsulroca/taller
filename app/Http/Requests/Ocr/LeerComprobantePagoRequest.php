<?php

namespace App\Http\Requests\Ocr;

use App\Models\Movimiento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LeerComprobantePagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Movimiento::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
