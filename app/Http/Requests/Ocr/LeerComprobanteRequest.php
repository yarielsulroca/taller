<?php

namespace App\Http\Requests\Ocr;

use App\Models\Comprobante;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LeerComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Comprobante::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'taller_id' => ['nullable', 'integer', 'exists:talleres,id'],
        ];
    }
}
