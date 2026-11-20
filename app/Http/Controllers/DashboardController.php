<?php

namespace App\Http\Controllers;

use App\Actions\Economia\ResumirFinanzas;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(ListarEconomicoRequest $request, ResumirFinanzas $resumen): Response
    {
        $usuario = $request->user();
        $verImportes = $usuario?->puedeVerImportes() ?? false;
        $taller = $request->tallerId();
        $desde = $request->desde();
        $hasta = $request->hasta();

        return Inertia::render('dashboard', [
            'kpis' => $resumen->kpis($taller, $desde, $hasta, $verImportes),
            'pendientes' => $resumen->pendientes($taller, $verImportes),
            'medios' => $resumen->medios($taller, $desde, $hasta, $verImportes),
            'iva' => $verImportes ? $resumen->iva($taller, $desde, $hasta) : null,
            'comparacion' => $resumen->comparacion($taller, $desde, $hasta, $verImportes),
            'serie' => $resumen->serieMensual($taller, $hasta, $verImportes),
            'alertas' => $resumen->alertas($taller, $desde, $hasta, $verImportes),
            'filtros' => [
                'taller' => $taller,
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'puedeVerImportes' => $verImportes,
        ]);
    }
}
