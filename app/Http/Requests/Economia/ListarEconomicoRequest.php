<?php

namespace App\Http\Requests\Economia;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListarEconomicoRequest extends FormRequest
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
            'estado' => ['nullable', 'string', 'max:40'],
            'taller' => ['nullable', 'integer', 'exists:talleres,id'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ];
    }

    public function q(): string
    {
        return trim((string) $this->input('q', ''));
    }

    public function tallerId(): ?int
    {
        $taller = $this->integer('taller');

        return $taller > 0 ? $taller : null;
    }

    public function desde(): CarbonInterface
    {
        return $this->date('desde') ?? now()->startOfMonth();
    }

    public function hasta(): CarbonInterface
    {
        return $this->date('hasta') ?? now()->endOfMonth();
    }
}
