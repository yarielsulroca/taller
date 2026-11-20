<?php

namespace App\Http\Controllers;

use App\Actions\Texto\CorregirTexto;
use App\Actions\Texto\RegistrarTerminos;
use App\Actions\Texto\SugerirTerminos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TextoController extends Controller
{
    public function sugerencias(Request $request, SugerirTerminos $sugerir): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'max:40'],
        ]);

        return response()->json([
            'sugerencias' => $sugerir->handle((string) $request->string('q')),
        ]);
    }

    public function corregir(Request $request, CorregirTexto $corregir): JsonResponse
    {
        $validado = $request->validate([
            'texto' => ['required', 'string', 'max:4000'],
        ]);

        return response()->json([
            'correcciones' => $corregir->handle((string) $validado['texto']),
        ]);
    }

    public function registrar(Request $request, RegistrarTerminos $registrar): JsonResponse
    {
        $validado = $request->validate([
            'texto' => ['required', 'string', 'max:4000'],
        ]);

        $registrar->handle((string) $validado['texto']);

        return response()->json(['ok' => true]);
    }
}
