<?php

namespace App\Http\Controllers;

use App\Actions\Vencimientos\GuardarGastoFijo;
use App\Http\Requests\Vencimientos\GuardarGastoFijoRequest;
use App\Models\GastoFijo;
use Illuminate\Http\RedirectResponse;

class GastoFijoController extends Controller
{
    public function store(GuardarGastoFijoRequest $request, GuardarGastoFijo $guardar): RedirectResponse
    {
        $gasto = $guardar->handle($request->validated());

        return to_route('vencimientos.index', ['pestania' => 'gastos', 'taller' => $gasto->taller_id]);
    }

    public function update(GuardarGastoFijoRequest $request, GastoFijo $gastoFijo, GuardarGastoFijo $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $gastoFijo);

        return to_route('vencimientos.index', ['pestania' => 'gastos', 'taller' => $gastoFijo->taller_id]);
    }

    public function archivar(GastoFijo $gastoFijo): RedirectResponse
    {
        $this->authorize('archivar', $gastoFijo);
        $gastoFijo->archivar();

        return to_route('vencimientos.index', ['pestania' => 'gastos', 'taller' => $gastoFijo->taller_id]);
    }
}
