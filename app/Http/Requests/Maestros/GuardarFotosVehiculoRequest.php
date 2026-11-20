<?php

namespace App\Http\Requests\Maestros;

use App\Domain\Vehiculos\VistaFoto;
use App\Models\Vehiculo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class GuardarFotosVehiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehiculo = $this->route('vehiculo');

        return $vehiculo instanceof Vehiculo
            && ($this->user()?->can('update', $vehiculo) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'vista' => ['required', Rule::enum(VistaFoto::class)],
            'nota' => ['nullable', 'string', 'max:180'],
            'fotos' => ['required', 'array', 'min:1', 'max:10'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function archivos(): array
    {
        $fotos = $this->file('fotos', []);

        if ($fotos instanceof UploadedFile) {
            return [$fotos];
        }

        return $fotos;
    }
}
