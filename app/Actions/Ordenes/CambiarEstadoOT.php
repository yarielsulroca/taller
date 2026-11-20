<?php

namespace App\Actions\Ordenes;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Actions\Economia\GenerarCuentaPorCobrarOT;
use App\Actions\Notificaciones\Notificar;
use App\Actions\Texto\RegistrarTerminos;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\CanalAprobacion;
use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\LineaPresupuesto;
use App\Domain\Ordenes\MaquinaEstadosOT;
use App\Domain\Ordenes\TotalesOT;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;
use App\Models\TransicionOT;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CambiarEstadoOT
{
    public function __construct(
        private RegistrarTerminos $registrarTerminos,
        private GenerarCuentaPorCobrarOT $generarCuenta,
        private RegistrarAuditoria $auditoria,
        private Notificar $notificar,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(OrdenTrabajo $orden, EstadoOT $hacia, User $usuario, array $datos = []): OrdenTrabajo
    {
        return DB::transaction(function () use ($orden, $hacia, $usuario, $datos): OrdenTrabajo {
            $orden = OrdenTrabajo::query()->lockForUpdate()->findOrFail($orden->id);
            $desde = $orden->estado;

            if (isset($datos['version']) && (int) $datos['version'] !== $orden->version) {
                throw ExcepcionDeDominio::de(
                    CodigoError::ConflictoConcurrencia,
                    'La orden cambió. Volvé a cargar y reintentá.',
                );
            }

            MaquinaEstadosOT::asegurar($desde, $hacia);
            $this->autorizar($orden, $desde, $hacia, $usuario);
            $this->guardarPrecondiciones($orden, $hacia, $usuario, $datos);

            $orden->estado = $hacia;
            $orden->version = $orden->version + 1;
            $orden->save();

            TransicionOT::query()->create([
                'orden_id' => $orden->id,
                'user_id' => $usuario->id,
                'desde' => $desde,
                'hacia' => $hacia,
                'motivo' => isset($datos['motivo']) ? trim((string) $datos['motivo']) : null,
                'created_at' => now(),
            ]);

            if ($hacia === EstadoOT::PendientePago) {
                $cuenta = $this->generarCuenta->handle($orden);

                if ($cuenta->saldoCentavos() === 0 && $orden->total_centavos > 0) {
                    $orden->estado = EstadoOT::Cobrado;
                    $orden->version = $orden->version + 1;
                    $orden->save();

                    TransicionOT::query()->create([
                        'orden_id' => $orden->id,
                        'user_id' => $usuario->id,
                        'desde' => EstadoOT::PendientePago,
                        'hacia' => EstadoOT::Cobrado,
                        'motivo' => 'Ya estaba cobrada con anticipos.',
                        'created_at' => now(),
                    ]);
                }
            }

            $this->auditarTransicion($orden, $desde, $hacia, $usuario, $datos);
            $this->avisarCambioEstado($orden, $desde, $orden->estado);

            return $orden->refresh();
        });
    }

    private function avisarCambioEstado(OrdenTrabajo $orden, EstadoOT $desde, EstadoOT $hacia): void
    {
        if ($desde === $hacia) {
            return;
        }

        $this->notificar->relanzarADestinatarios(
            TipoNotificacion::OtCambioEstado,
            sprintf(
                'La orden %s pasó de %s a %s.',
                $orden->numero,
                $desde->etiqueta(),
                $hacia->etiqueta(),
            ),
            'orden',
            $orden->id,
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function auditarTransicion(
        OrdenTrabajo $orden,
        EstadoOT $desde,
        EstadoOT $hacia,
        User $usuario,
        array $datos,
    ): void {
        $accion = match (true) {
            $hacia === EstadoOT::Cancelada => AccionAuditoria::Cancelar,
            $desde === EstadoOT::Cerrada => AccionAuditoria::Reabrir,
            $hacia === EstadoOT::PendientePago && $desde === EstadoOT::EnTaller => AccionAuditoria::Validar,
            $hacia === EstadoOT::EnTaller && $desde === EstadoOT::Presupuestado => AccionAuditoria::Aprobar,
            default => null,
        };

        if ($accion === null) {
            return;
        }

        $this->auditoria->handle(
            $accion,
            'orden',
            $orden->id,
            ['estado' => $desde->value],
            ['estado' => $orden->estado->value],
            isset($datos['motivo']) ? trim((string) $datos['motivo']) : null,
            $usuario,
        );
    }

    private function autorizar(OrdenTrabajo $orden, EstadoOT $desde, EstadoOT $hacia, User $usuario): void
    {
        if ($hacia === EstadoOT::Cancelada && ! $usuario->can('cancelar', $orden)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SinPermiso,
                'No podés cancelar una orden.',
            );
        }

        if ($desde === EstadoOT::Cerrada && ! $usuario->can('reabrir', $orden)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SinPermiso,
                'Sólo un administrador puede reabrir una orden cerrada.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardarPrecondiciones(OrdenTrabajo $orden, EstadoOT $hacia, User $usuario, array $datos): void
    {
        $orden->loadMissing('items');

        if ($hacia === EstadoOT::Revision) {
            $orden->diagnostico = isset($datos['diagnostico'])
                ? trim((string) $datos['diagnostico'])
                : $orden->diagnostico;

            if (is_string($orden->diagnostico) && $orden->diagnostico !== '') {
                $this->registrarTerminos->handle($orden->diagnostico);
            }

            return;
        }

        if ($hacia === EstadoOT::Presupuestado) {
            $lineas = $orden->items
                ->map(fn (ItemOT $item): LineaPresupuesto => new LineaPresupuesto(
                    tipo: $item->tipo,
                    cantidad: (string) $item->cantidad,
                    precioUnitario: $item->precio_unitario_centavos === null
                        ? null
                        : Dinero::deCentavos($item->precio_unitario_centavos),
                    descuento: Dinero::deCentavos($item->descuento_centavos),
                    origen: $item->origen_pieza,
                ))
                ->all();

            if (! TotalesOT::hayItemConPrecio($lineas)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Para presupuestar hace falta al menos un ítem con precio.',
                );
            }

            $dias = isset($datos['vigencia_dias']) ? (int) $datos['vigencia_dias'] : 15;
            $orden->presupuesto_vigente_hasta = now()->addDays(max(1, $dias));

            return;
        }

        if ($hacia === EstadoOT::EnTaller) {
            if ($orden->presupuesto_vigente_hasta !== null && $orden->presupuesto_vigente_hasta->lt(now()->startOfDay())) {
                throw ExcepcionDeDominio::de(
                    CodigoError::PresupuestoVencido,
                    'El presupuesto está vencido. Hay que re-presupuestar.',
                );
            }

            $quien = trim((string) ($datos['aprobacion_quien'] ?? ''));

            if ($quien === '') {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'Hay que registrar quién aprobó el presupuesto.',
                );
            }

            $orden->aprobacion_quien = $quien;
            $orden->aprobacion_canal = CanalAprobacion::from((string) ($datos['aprobacion_canal'] ?? CanalAprobacion::Presencial->value));
            $orden->aprobacion_en = now();

            return;
        }

        if ($hacia === EstadoOT::PendientePago && $orden->estado === EstadoOT::EnTaller) {
            if (! $usuario->can('validarCierre', $orden)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SinPermiso,
                    'El cierre técnico lo valida el jefe de taller o administración.',
                );
            }

            foreach ($orden->items as $item) {
                if (! $item->estado->estaCerrado()) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::EstadoInvalido,
                        'Hay operaciones sin completar ni marcar como no realizadas.',
                    );
                }

                if ($item->estado === EstadoItem::NoRealizado && trim((string) $item->motivo_no_realizado) === '') {
                    throw ExcepcionDeDominio::de(
                        CodigoError::EstadoInvalido,
                        'Una operación no realizada necesita motivo.',
                    );
                }
            }

            $orden->validado_por = $usuario->id;
            $orden->validado_en = now();
        }
    }
}
