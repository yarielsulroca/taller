<?php

namespace App\Http\Controllers;

use App\Actions\Fiscal\SugerirPadron;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\DeterminarTipoComprobante;
use App\Models\Taller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PadronController extends Controller
{
    public function estado(Request $request): JsonResponse
    {
        $taller = $this->tallerDe($request);

        if (! $taller instanceof Taller) {
            return response()->json([
                'disponible' => false,
                'vence_el' => null,
                'ambiente' => null,
            ]);
        }

        return response()->json([
            'disponible' => $taller->arcaDisponible(),
            'vence_el' => $taller->arca_vence_el?->toDateString(),
            'ambiente' => $taller->arca_ambiente->value,
        ]);
    }

    public function sugerir(Request $request, string $cuit, SugerirPadron $sugerir): JsonResponse
    {
        $taller = $this->tallerDe($request);

        if (! $taller instanceof Taller) {
            return response()->json(['disponible' => false, 'sugerencia' => null]);
        }

        $sugerencia = $sugerir->handle($cuit, $taller);

        return response()->json([
            'disponible' => $taller->arcaDisponible(),
            'sugerencia' => $sugerencia?->vista(),
        ]);
    }

    public function tipoComprobante(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'emisor' => ['required', Rule::enum(CondicionIva::class)],
            'receptor' => ['required', Rule::enum(CondicionIva::class)],
        ]);

        $tipo = DeterminarTipoComprobante::para(
            CondicionIva::from((string) $datos['emisor']),
            CondicionIva::from((string) $datos['receptor']),
        );

        return response()->json([
            'tipo' => $tipo->value,
            'etiqueta' => $tipo->etiqueta(),
            'es_fiscal' => $tipo->esFiscal(),
        ]);
    }

    private function tallerDe(Request $request): ?Taller
    {
        $tallerId = $request->integer('taller') ?: null;

        if ($tallerId === null) {
            return null;
        }

        return Taller::query()->activos()->find($tallerId);
    }
}
