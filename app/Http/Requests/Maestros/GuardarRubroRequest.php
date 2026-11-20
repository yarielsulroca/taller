<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Catalogos\TipoRubro;
use App\Models\Rubro;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarRubroRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rubro = $this->route('rubro');

        if ($rubro instanceof Rubro) {
            return $this->user()?->can('update', $rubro) ?? false;
        }

        return $this->user()?->can('create', Rubro::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::enum(TipoRubro::class)],
        ];
    }
}
