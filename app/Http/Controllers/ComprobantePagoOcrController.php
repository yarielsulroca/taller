<?php

namespace App\Http\Controllers;

use App\Actions\Ocr\LeerComprobantePagoOcr;
use App\Http\Requests\Ocr\LeerComprobantePagoRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class ComprobantePagoOcrController extends Controller
{
    public function __invoke(LeerComprobantePagoRequest $request, LeerComprobantePagoOcr $leer): JsonResponse
    {
        $archivo = $request->file('archivo');
        abort_unless($archivo instanceof UploadedFile, 422);

        return response()->json($leer->handle($archivo));
    }
}
