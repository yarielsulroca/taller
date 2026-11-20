<?php

namespace App\Http\Controllers;

use App\Domain\Busqueda\RecursoBusqueda;
use App\Domain\Fiscal\Cuit;
use App\Http\Requests\BusquedaRequest;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class BusquedaController extends Controller
{
    public function __invoke(BusquedaRequest $request, RecursoBusqueda $recurso): JsonResponse
    {
        $usuario = $request->user();

        if ($usuario?->esSoloMecanico() && ! in_array($recurso, [RecursoBusqueda::Vehiculos, RecursoBusqueda::Ordenes], true)) {
            abort(403);
        }

        // Liberar el lock de sesión: el SSE de notificaciones lo retiene y en tablet
        // bloquea la búsqueda / autocompletado varios segundos.
        $request->session()->save();

        $q = trim((string) ($request->validated('q') ?? ''));

        $resultados = match ($recurso) {
            RecursoBusqueda::Talleres => $this->talleres($q),
            RecursoBusqueda::Clientes => $this->clientes($q),
            RecursoBusqueda::Empresas => $this->empresas($q),
            RecursoBusqueda::Vehiculos => $this->vehiculos($q),
            RecursoBusqueda::Proveedores => $this->proveedores($q),
            RecursoBusqueda::Trabajadores => $this->trabajadores($q),
            RecursoBusqueda::Ordenes => $this->ordenes($q, $request->integer('taller') ?: null),
        };

        return response()->json([
            'recurso' => $recurso->value,
            'resultados' => $resultados,
        ]);
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function talleres(string $q): array
    {
        return $this->map(
            Taller::query()->activos()->coinciden($q)->orderBy('razon_social')->limit(15)->get(),
            fn (Taller $taller) => [
                'id' => $taller->id,
                'etiqueta' => $taller->razon_social,
                'detalle' => Cuit::de($taller->cuit)->formato(),
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function clientes(string $q): array
    {
        return $this->map(
            Cliente::query()->activos()->with('empresa')->coinciden($q)->orderBy('nombre')->limit(15)->get(),
            fn (Cliente $cliente) => [
                'id' => $cliente->id,
                'etiqueta' => $cliente->nombre,
                'detalle' => $cliente->nro_doc.($cliente->empresa ? ' · '.$cliente->empresa->razon_social : ''),
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function empresas(string $q): array
    {
        return $this->map(
            Empresa::query()->activos()->coinciden($q)->orderBy('razon_social')->limit(15)->get(),
            fn (Empresa $empresa) => [
                'id' => $empresa->id,
                'etiqueta' => $empresa->razon_social,
                'detalle' => Cuit::de($empresa->cuit)->formato(),
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null, km?: int}>
     */
    private function vehiculos(string $q): array
    {
        return $this->map(
            Vehiculo::query()->activos()->with('cliente')->coinciden($q)->orderBy('patente')->limit(15)->get(),
            fn (Vehiculo $vehiculo) => [
                'id' => $vehiculo->id,
                'etiqueta' => $vehiculo->patente,
                'detalle' => trim($vehiculo->marca.' '.$vehiculo->modelo.' · '.$vehiculo->cliente->nombre),
                'km' => $vehiculo->km_actual,
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function proveedores(string $q): array
    {
        return $this->map(
            Proveedor::query()->activos()->coinciden($q)->orderBy('razon_social')->limit(15)->get(),
            fn (Proveedor $proveedor) => [
                'id' => $proveedor->id,
                'etiqueta' => $proveedor->razon_social,
                'detalle' => Cuit::de($proveedor->cuit)->formato(),
                'cond_iva' => $proveedor->cond_iva?->value,
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function trabajadores(string $q): array
    {
        return $this->map(
            Trabajador::query()->activos()->coinciden($q)->orderBy('nombre')->limit(15)->get(),
            fn (Trabajador $trabajador) => [
                'id' => $trabajador->id,
                'etiqueta' => $trabajador->nombre,
                'detalle' => null,
            ],
        );
    }

    /**
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null}>
     */
    private function ordenes(string $q, ?int $tallerId): array
    {
        return $this->map(
            OrdenTrabajo::query()
                ->with(['vehiculo', 'cliente'])
                ->coinciden($q)
                ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
                ->latest()
                ->limit(15)
                ->get(),
            fn (OrdenTrabajo $orden) => [
                'id' => $orden->id,
                'etiqueta' => $orden->numero,
                'detalle' => $orden->vehiculo->patente.' · '.$orden->cliente->nombre,
            ],
        );
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Collection<int, TModel>  $registros
     * @param  callable(TModel): array{id: int, etiqueta: string, detalle: string|null, km?: int, cond_iva?: string|null}  $mapeo
     * @return array<int, array{id: int, etiqueta: string, detalle: string|null, km?: int, cond_iva?: string|null}>
     */
    private function map(Collection $registros, callable $mapeo): array
    {
        return $registros->map($mapeo)->values()->all();
    }
}
