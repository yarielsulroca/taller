<?php

namespace App\Actions\Ordenes;

use App\Actions\Notificaciones\Notificar;
use App\Actions\Texto\RegistrarTerminos;
use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\LineaPresupuesto;
use App\Domain\Ordenes\OrigenPieza;
use App\Domain\Ordenes\TipoItem;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class GuardarItemOT
{
    public function __construct(
        private RecalcularTotalesOT $totales,
        private RegistrarTerminos $registrarTerminos,
        private Notificar $notificar,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(OrdenTrabajo $orden, array $datos, User $usuario, ?ItemOT $item = null): ItemOT
    {
        return DB::transaction(function () use ($orden, $datos, $usuario, $item): ItemOT {
            $this->asegurarEditable($orden);

            $tipo = TipoItem::from((string) $datos['tipo']);
            $origen = $tipo === TipoItem::Repuesto
                ? OrigenPieza::from((string) ($datos['origen_pieza'] ?? OrigenPieza::Taller->value))
                : null;
            $precio = $this->precio($datos, $usuario, $item);
            $descuento = $usuario->puedeVerImportes()
                ? Dinero::de((string) ($datos['descuento'] ?? '0'))
                : Dinero::deCentavos($item instanceof ItemOT ? $item->descuento_centavos : 0);
            $costo = $usuario->puedeVerImportes() && isset($datos['costo_unitario']) && $datos['costo_unitario'] !== ''
                ? Dinero::de((string) $datos['costo_unitario'])->centavos()
                : ($item instanceof ItemOT ? $item->costo_unitario_centavos : null);
            $linea = new LineaPresupuesto(
                tipo: $tipo,
                cantidad: (string) $datos['cantidad'],
                precioUnitario: $precio,
                descuento: $descuento,
                origen: $origen,
            );

            if ($this->presupuestoAprobado($orden) && $item instanceof ItemOT) {
                $subtotalAnterior = $item->subtotal_centavos;
                $subtotalNuevo = $linea->subtotal()->centavos();

                if ($subtotalAnterior !== $subtotalNuevo) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::EstadoInvalido,
                        'Con el presupuesto aprobado no se cambia el subtotal. Hay que volver a presupuestar.',
                    );
                }
            }

            $item ??= new ItemOT;
            $mecanicoAnterior = $item->exists ? $item->mecanico_id : null;
            $mecanicoNuevo = isset($datos['mecanico_id']) && $datos['mecanico_id'] !== ''
                ? (int) $datos['mecanico_id']
                : $item->mecanico_id;
            $item->fill([
                'orden_id' => $orden->id,
                'tipo' => $tipo,
                'descripcion' => trim((string) $datos['descripcion']),
                'cantidad' => $linea->cantidad,
                'precio_unitario_centavos' => $precio?->centavos(),
                'descuento_centavos' => $descuento->centavos(),
                'costo_unitario_centavos' => $costo,
                'subtotal_centavos' => $linea->subtotal()->centavos(),
                'origen_pieza' => $origen,
                'estado' => $item->exists ? $item->estado : EstadoItem::Pendiente,
                'mecanico_id' => $mecanicoNuevo,
                'notas' => self::texto($datos['notas'] ?? null),
            ]);
            $item->save();
            $this->registrarTerminos->handle($item->descripcion, (string) $item->notas);
            $this->totales->handle($orden->refresh());

            if ($mecanicoNuevo !== null && $mecanicoNuevo !== $mecanicoAnterior) {
                $this->apagarSinAsignar($orden);
            }

            return $item;
        });
    }

    public function quitar(OrdenTrabajo $orden, ItemOT $item, User $usuario): void
    {
        DB::transaction(function () use ($orden, $item, $usuario): void {
            $this->asegurarEditable($orden);

            if ($item->orden_id !== $orden->id) {
                throw ExcepcionDeDominio::de(CodigoError::NoEncontrado, 'Esa operación no es de esta orden.');
            }

            if ($item->estado !== EstadoItem::Pendiente) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Sólo se quitan operaciones pendientes. Las demás se marcan no realizadas.',
                );
            }

            if ($this->presupuestoAprobado($orden) && $item->subtotal_centavos > 0) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Con el presupuesto aprobado no se quita una operación con precio.',
                );
            }

            if (! $usuario->puedeVerImportes() && $item->subtotal_centavos > 0) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SinPermiso,
                    'El mecánico no puede quitar una operación con precio.',
                );
            }

            $item->delete();
            $this->totales->handle($orden->refresh());
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function marcar(OrdenTrabajo $orden, ItemOT $item, array $datos): ItemOT
    {
        return DB::transaction(function () use ($orden, $item, $datos): ItemOT {
            if ($orden->estado !== EstadoOT::EnTaller) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Las operaciones se marcan cuando el trabajo está en taller.',
                );
            }

            $estado = EstadoItem::from((string) $datos['estado']);

            if ($estado === EstadoItem::NoRealizado && trim((string) ($datos['motivo_no_realizado'] ?? '')) === '') {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'Hay que indicar el motivo si no se realiza la operación.',
                );
            }

            $item->estado = $estado;
            $item->motivo_no_realizado = $estado === EstadoItem::NoRealizado
                ? trim((string) $datos['motivo_no_realizado'])
                : null;
            $item->save();

            if ($estado === EstadoItem::EnCurso || $estado === EstadoItem::Completado) {
                $this->notificar->aDestinatarios(
                    TipoNotificacion::OtEnTrabajo,
                    sprintf(
                        'Ya están trabajando sobre el auto de la orden %s (%s).',
                        $orden->numero,
                        $item->descripcion,
                    ),
                    'orden',
                    $orden->id,
                );
            }

            return $item;
        });
    }

    private function apagarSinAsignar(OrdenTrabajo $orden): void
    {
        if ($orden->mecanico_responsable_id === null
            && ! $orden->items()->whereNotNull('mecanico_id')->exists()
        ) {
            return;
        }

        $this->notificar->apagar(TipoNotificacion::OtSinAsignar, 'orden', $orden->id);
    }

    private function asegurarEditable(OrdenTrabajo $orden): void
    {
        if ($orden->estado->esFinal()) {
            throw ExcepcionDeDominio::de(
                CodigoError::OtCerrada,
                'Una orden cerrada o cancelada no se edita.',
            );
        }
    }

    private function presupuestoAprobado(OrdenTrabajo $orden): bool
    {
        return in_array($orden->estado, [
            EstadoOT::EnTaller,
            EstadoOT::PendientePago,
            EstadoOT::Cobrado,
            EstadoOT::Entregado,
        ], true);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function precio(array $datos, User $usuario, ?ItemOT $item): ?Dinero
    {
        if (! $usuario->puedeVerImportes()) {
            return $item?->precio_unitario_centavos === null
                ? null
                : Dinero::deCentavos($item->precio_unitario_centavos);
        }

        if (! isset($datos['precio_unitario']) || $datos['precio_unitario'] === '') {
            return null;
        }

        return Dinero::de((string) $datos['precio_unitario']);
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
