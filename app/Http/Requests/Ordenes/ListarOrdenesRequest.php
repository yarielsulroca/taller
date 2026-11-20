<?php

namespace App\Http\Requests\Ordenes;

use App\Domain\Ordenes\EstadoOT;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarOrdenesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', Rule::enum(EstadoOT::class)],
            'taller' => ['nullable', 'integer', 'exists:talleres,id'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ];
    }

    public function q(): string
    {
        return trim((string) $this->input('q', ''));
    }
}
