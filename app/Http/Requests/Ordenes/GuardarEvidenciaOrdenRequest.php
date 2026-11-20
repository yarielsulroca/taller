<?php

namespace App\Http\Requests\Ordenes;

use App\Domain\Ordenes\MomentoEvidencia;
use App\Models\OrdenTrabajo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class GuardarEvidenciaOrdenRequest extends FormRequest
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
            'momento' => ['required', Rule::enum(MomentoEvidencia::class)],
            'item_id' => ['nullable', 'integer', 'exists:ot_items,id'],
            'nota' => ['nullable', 'string', 'max:255'],
            'archivos' => ['required', 'array', 'min:1', 'max:10'],
            'archivos.*' => ['file', 'max:20480'],
        ];
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function archivos(): array
    {
        $archivos = $this->file('archivos', []);

        return is_array($archivos) ? array_values($archivos) : [$archivos];
    }
}
